<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $permissionDefinitions = [
            'dashboard.view' => ['View dashboard', 'dashboard', 'View the admin dashboard.'],
            'articles.view' => ['View articles', 'articles', 'View editorial content.'],
            'articles.create' => ['Create articles', 'articles', 'Create article drafts.'],
            'articles.edit-own' => ['Edit own articles', 'articles', 'Edit articles authored by the admin.'],
            'articles.edit-any' => ['Edit any article', 'articles', 'Edit any article.'],
            'articles.review' => ['Review articles', 'articles', 'Review submitted articles.'],
            'articles.publish' => ['Publish articles', 'articles', 'Publish or schedule verified articles.'],
            'comments.moderate' => ['Moderate comments', 'comments', 'Moderate reader comments.'],
            'categories.manage' => ['Manage categories', 'categories', 'Create and edit categories.'],
            'tags.manage' => ['Manage tags', 'tags', 'Create and edit article tags.'],
            'media.manage' => ['Manage media', 'media', 'Upload and manage editorial media.'],
            'epaper.manage' => ['Manage e-paper', 'epaper', 'Upload and manage e-paper editions.'],
            'admins.manage' => ['Manage admins', 'admins', 'Manage administrator accounts and roles.'],
            'settings.manage' => ['Manage settings', 'settings', 'Manage application settings.'],
            'readers.view' => ['View readers', 'readers', 'View registered reader accounts.'],
        ];

        $permissions = [];

        foreach ($permissionDefinitions as $slug => [$name, $group, $description]) {
            $permissions[$slug] = Permission::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'group' => $group, 'description' => $description],
            );
        }

        $roleDefinitions = [
            'super-admin' => ['Super Admin', array_keys($permissionDefinitions)],
            'editor' => ['Editor', [
                'dashboard.view',
                'articles.view',
                'articles.create',
                'articles.edit-any',
                'articles.review',
                'articles.publish',
                'comments.moderate',
                'categories.manage',
                'tags.manage',
                'media.manage',
                'epaper.manage',
                'readers.view',
            ]],
            'author' => ['Author', [
                'dashboard.view',
                'articles.view',
                'articles.create',
                'articles.edit-own',
            ]],
        ];

        foreach ($roleDefinitions as $slug => [$name, $permissionSlugs]) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $name.' role', 'is_system' => true],
            );

            $role->permissions()->sync(
                array_map(
                    static fn (string $permissionSlug): int => $permissions[$permissionSlug]->id,
                    $permissionSlugs,
                ),
            );
        }
    }
}
