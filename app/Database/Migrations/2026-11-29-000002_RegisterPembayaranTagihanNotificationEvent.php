<?php

namespace App\Database\Migrations;

use App\Database\Seeds\NotificationEventTypeSeeder;
use App\Enums\NotificationEvent;
use CodeIgniter\Database\Migration;
use Config\Database;

class RegisterPembayaranTagihanNotificationEvent extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('notification_event_types')) {
            return;
        }

        Database::seeder()->call('NotificationEventTypeSeeder');

        $exists = $this->db->table('notification_event_types')
            ->where('event_type', NotificationEvent::PEMBAYARAN_TAGIHAN)
            ->countAllResults();

        if ($exists === 0) {
            $seeder = new NotificationEventTypeSeeder(new Database(), $this->db);
            $seeder->run();
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('notification_event_types')) {
            return;
        }

        $this->db->table('notification_event_types')
            ->where('event_type', NotificationEvent::PEMBAYARAN_TAGIHAN)
            ->delete();
    }
}
