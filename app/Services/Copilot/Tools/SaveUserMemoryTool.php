<?php

namespace App\Services\Copilot\Tools;

use App\Exceptions\ServiceException;
use App\Services\Copilot\MemoryService;
use App\Services\Copilot\PiiGuard;

class SaveUserMemoryTool implements CopilotToolInterface
{
    private const ALLOWED_CATEGORIES = ['preference', 'project_context', 'business_rule'];

    private MemoryService $memoryService;
    private PiiGuard $piiGuard;

    public function __construct(
        ?MemoryService $memoryService = null,
        ?PiiGuard $piiGuard = null,
    ) {
        $this->piiGuard = $piiGuard ?? new PiiGuard();
        $this->memoryService = $memoryService ?? new MemoryService(piiGuard: $this->piiGuard);
    }

    public function getName(): string
    {
        return 'save_user_memory';
    }

    public function getDescription(): string
    {
        return 'Menyimpan preferensi atau konteks kerja pribadi user (bukan angka transaksi real-time dan bukan data sensitif konsumen) ke memori pribadi user.';
    }

    public function getDeclaration(): array
    {
        return [
            'type'     => 'function',
            'function' => [
                'name'        => $this->getName(),
                'description' => $this->getDescription(),
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'title' => [
                            'type'        => 'string',
                            'description' => 'Judul singkat memori pribadi (maksimal 100 karakter).',
                        ],
                        'content' => [
                            'type'        => 'string',
                            'description' => 'Isi preferensi atau konteks kerja pribadi user (maksimal 500 karakter, tanpa data sensitif/PII atau angka transaksi real-time).',
                        ],
                        'category' => [
                            'type'        => 'string',
                            'enum'        => self::ALLOWED_CATEGORIES,
                            'description' => 'Kategori memori: preference (default), project_context, atau business_rule.',
                        ],
                        'importance' => [
                            'type'        => 'integer',
                            'description' => 'Tingkat prioritas memori dari 1 sampai 5 (default 3).',
                        ],
                    ],
                    'required' => ['title', 'content'],
                ],
            ],
        ];
    }

    public function execute(int $userId, array $arguments): array
    {
        $title = is_string($arguments['title'] ?? null) ? trim($arguments['title']) : '';
        $content = is_string($arguments['content'] ?? null) ? trim($arguments['content']) : '';

        $rawCategory = $arguments['category'] ?? null;
        $category = is_string($rawCategory) ? strtolower(trim($rawCategory)) : '';
        if ($category === '') {
            $category = 'preference';
        } elseif (! in_array($category, self::ALLOWED_CATEGORIES, true)) {
            return $this->piiGuard->assertSafePayload([
                'status'  => 'rejected',
                'message' => 'Kategori memori tidak valid. Gunakan: ' . implode(', ', self::ALLOWED_CATEGORIES) . '.',
            ]);
        }

        $importance = array_key_exists('importance', $arguments) && $arguments['importance'] !== null && $arguments['importance'] !== ''
            ? $arguments['importance']
            : 3;

        try {
            $created = $this->memoryService->createMemory($userId, [
                'scope'      => 'user',
                'category'   => $category,
                'title'      => $title,
                'content'    => $content,
                'importance' => $importance,
            ], 'tool');

            return $this->piiGuard->assertSafePayload([
                'status' => 'ok',
                'memory' => [
                    'id'         => (int) ($created['id'] ?? 0),
                    'title'      => (string) ($created['title'] ?? ''),
                    'category'   => (string) ($created['category'] ?? $category),
                    'importance' => (int) ($created['importance'] ?? 3),
                ],
            ]);
        } catch (ServiceException $e) {
            return $this->piiGuard->assertSafePayload([
                'status'  => 'rejected',
                'message' => $e->getMessage(),
            ]);
        }
    }
}
