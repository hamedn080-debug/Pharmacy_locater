<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    private const PERMISSIONS = [
        'users.manage' => 'إدارة المستخدمين',
        'pharmacies.review' => 'مراجعة الصيدليات واعتمادها',
        'medicines.manage' => 'إدارة دليل الأدوية',
        'suppliers.manage' => 'إدارة الموردين والأسعار',
        'reports.view_all' => 'عرض تقارير النظام كله',
        'pharmacy.manage' => 'إدارة بيانات صيدلياته وساعات عملها',
        'inventory.manage' => 'إدارة مخزون صيدلياته',
        'reservations.fulfil' => 'تسليم الحجوزات وإلغاؤها',
        'restock.manage' => 'إدارة طلبات التوريد',
        'interactions.manage' => 'إدارة التواصل مع العملاء',
        'reservations.create' => 'حجز دواء',
        'availability.request' => 'طلب التنبيه عند التوفر',
    ];

    private const ROLES = [
        'admin' => ['مدير النظام', 'Admin', [
            'users.manage', 'pharmacies.review', 'medicines.manage', 'suppliers.manage', 'reports.view_all',
        ]],
        'pharmacy_owner' => ['صاحب صيدلية', 'Pharmacy owner', [
            'pharmacy.manage', 'inventory.manage', 'reservations.fulfil', 'restock.manage', 'interactions.manage',
        ]],
        'customer' => ['عميل', 'Customer', [
            'reservations.create', 'availability.request',
        ]],
    ];

    public function run(): void
    {
        $time = ['created_at' => now(), 'updated_at' => now()];
        $ids = [];

        foreach (self::PERMISSIONS as $name => $label) {
            $ids[$name] = DB::table('permissions')->insertGetId(['name' => $name, 'label_ar' => $label] + $time);
        }

        foreach (self::ROLES as $name => [$ar, $en, $permissions]) {
            $roleId = DB::table('roles')->insertGetId(['name' => $name, 'label_ar' => $ar, 'label_en' => $en] + $time);

            foreach ($permissions as $permission) {
                DB::table('permission_role')->insert(['role_id' => $roleId, 'permission_id' => $ids[$permission]]);
            }
        }
    }
}
