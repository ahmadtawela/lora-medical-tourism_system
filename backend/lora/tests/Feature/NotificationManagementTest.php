<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_a_read_notification_after_a_week(): void
    {
        $notification = Notification::create([
            'type' => 'new_report',
            'title' => 'تنبيه قديم',
            'is_read' => true,
        ]);
        Notification::whereKey($notification->id)->update([
            'created_at' => now()->subDays(Notification::DELETE_AFTER_DAYS + 1),
        ]);
        Sanctum::actingAs(Admin::factory()->create());

        $this->getJson('/api/admin/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.can_delete', true);

        $this->deleteJson("/api/admin/notifications/{$notification->id}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف التنبيه بنجاح.');

        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }

    public function test_admin_cannot_delete_unread_or_recent_read_notifications(): void
    {
        $unread = Notification::create([
            'type' => 'new_report',
            'title' => 'تنبيه غير مقروء',
            'is_read' => false,
        ]);
        $recent = Notification::create([
            'type' => 'payment_overdue',
            'title' => 'تنبيه حديث',
            'is_read' => true,
        ]);
        Notification::whereKey($unread->id)->update([
            'created_at' => now()->subDays(Notification::DELETE_AFTER_DAYS + 1),
        ]);
        Sanctum::actingAs(Admin::factory()->create());

        $this->getJson('/api/admin/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.can_delete', false)
            ->assertJsonPath('data.1.can_delete', false);

        $this->deleteJson("/api/admin/notifications/{$unread->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'لا يمكن حذف تنبيه غير مقروء.');
        $this->deleteJson("/api/admin/notifications/{$recent->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'يمكن حذف التنبيه بعد مرور أسبوع على إنشائه.');

        $this->assertDatabaseHas('notifications', ['id' => $unread->id]);
        $this->assertDatabaseHas('notifications', ['id' => $recent->id]);
    }
}
