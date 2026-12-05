<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AuthorizationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = collect(['companies.view' => 'Ver empresas', 'companies.create' => 'Crear empresas', 'companies.update' => 'Editar empresas', 'members.manage' => 'Administrar miembros', 'audit.view' => 'Ver auditoría', 'accounting.configure' => 'Configurar contabilidad', 'periods.close' => 'Cerrar períodos', 'entries.view' => 'Ver asientos', 'entries.create' => 'Crear asientos', 'entries.post' => 'Contabilizar asientos', 'entries.reverse' => 'Reversar asientos', 'reports.view' => 'Ver reportes', 'documents.manage' => 'Administrar compras y ventas', 'inventory.manage' => 'Administrar inventarios', 'banking.manage' => 'Administrar bancos', 'tax.manage' => 'Generar borradores tributarios'])
            ->map(fn (string $name, string $code): Permission => Permission::query()->updateOrCreate(['code' => $code], ['name' => $name]));

        $roles = [
            'owner' => ['Propietario', $permissions->keys()->all()],
            'admin' => ['Administrador', $permissions->keys()->all()],
            'accountant' => ['Contador', ['companies.view', 'companies.update', 'accounting.configure', 'periods.close', 'entries.view', 'entries.create', 'entries.post', 'entries.reverse', 'reports.view', 'documents.manage', 'inventory.manage', 'banking.manage', 'tax.manage']],
            'assistant' => ['Auxiliar', ['companies.view', 'entries.view', 'entries.create', 'documents.manage', 'inventory.manage', 'banking.manage']],
            'auditor' => ['Auditor', ['companies.view', 'audit.view', 'entries.view', 'reports.view']],
            'client' => ['Cliente', ['companies.view', 'reports.view']],
        ];

        foreach ($roles as $code => [$name, $rolePermissions]) {
            $role = Role::query()->updateOrCreate(['code' => $code], ['name' => $name, 'is_system' => true]);
            $role->permissions()->sync($permissions->only($rolePermissions)->pluck('id')->all());
        }
    }
}
