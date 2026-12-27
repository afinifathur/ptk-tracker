<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PdcaRolePermissionSeeder extends Seeder
{
    public const FLANGE_DEPT_IDS = [11, 13, 12, 27, 21, 15, 10];

    public const FITTING_DEPT_IDS = [17, 16, 20, 22, 19, 18, 28];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = config('auth.defaults.guard', 'web');

        $pdcaPermissions = [
            'pdca.view',
            'pdca.create',
            'pdca.update',
            'pdca.submit',
            'pdca.approve',
            'pdca.reject',
            'menu.pdca',
            'menu.pdca_queue',
        ];

        foreach ($pdcaPermissions as $permName) {
            Permission::firstOrCreate(['name' => $permName, 'guard_name' => $guard]);
        }

        // Pastikan permission PTK dasar tersedia (untuk test terisolasi)
        foreach (['ptk.view', 'ptk.export'] as $basePerm) {
            Permission::firstOrCreate(['name' => $basePerm, 'guard_name' => $guard]);
        }

        // Role QA Staff (read-only PTK + akses penuh isi/submit PDCA)
        $qaRole = Role::firstOrCreate(['name' => 'qa_staff', 'guard_name' => $guard]);
        $qaRole->syncPermissions([
            'ptk.view',
            'ptk.export',
            'pdca.view',
            'pdca.create',
            'pdca.update',
            'pdca.submit',
            'menu.pdca',
        ]);

        // Tambah izin approval PDCA pada kabag_qc & director tanpa mengubah izin PTK existing
        if ($kabag = Role::where('name', 'kabag_qc')->where('guard_name', $guard)->first()) {
            $kabag->givePermissionTo(['pdca.view', 'pdca.approve', 'pdca.reject', 'menu.pdca_queue']);
        }

        if ($director = Role::where('name', 'director')->where('guard_name', $guard)->first()) {
            $director->givePermissionTo(['pdca.view', 'pdca.approve', 'pdca.reject', 'menu.pdca_queue']);
        }

        // Buat permission view-dept-{id} untuk seluruh departemen Flange & Fitting yang ada di DB
        $allTargetDeptIds = array_values(array_unique(array_merge(self::FLANGE_DEPT_IDS, self::FITTING_DEPT_IDS)));
        $existingDeptIds = Department::whereIn('id', $allTargetDeptIds)->pluck('id')->all();

        foreach ($existingDeptIds as $deptId) {
            Permission::firstOrCreate(['name' => "view-dept-{$deptId}", 'guard_name' => $guard]);
        }

        $initialPassword = env('QA_INITIAL_PASSWORD');
        $makePassword = static fn (): string => Hash::make(
            is_string($initialPassword) && $initialPassword !== '' ? $initialPassword : Str::random(32)
        );

        // Buat / sinkronkan akun QA Flange & QA Fitting (tidak menimpa password akun existing)
        $flangeUser = User::firstOrCreate(
            ['email' => 'adminqaflange@peroniks.com'],
            [
                'name' => 'Admin QA Flange',
                'password' => $makePassword(),
                'department_id' => in_array(21, $existingDeptIds, true) ? 21 : null,
            ]
        );
        $flangeUser->syncRoles([$qaRole]);
        $flangePerms = collect(self::FLANGE_DEPT_IDS)
            ->intersect($existingDeptIds)
            ->map(fn (int $id) => "view-dept-{$id}")
            ->values()
            ->all();
        $flangeUser->syncPermissions($flangePerms);

        $fittingUser = User::firstOrCreate(
            ['email' => 'adminqafitting@peroniks.com'],
            [
                'name' => 'Admin QA Fitting',
                'password' => $makePassword(),
                'department_id' => in_array(22, $existingDeptIds, true) ? 22 : null,
            ]
        );
        $fittingUser->syncRoles([$qaRole]);
        $fittingPerms = collect(self::FITTING_DEPT_IDS)
            ->intersect($existingDeptIds)
            ->map(fn (int $id) => "view-dept-{$id}")
            ->values()
            ->all();
        $fittingUser->syncPermissions($fittingPerms);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
