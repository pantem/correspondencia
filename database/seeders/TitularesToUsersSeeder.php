<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Titular;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TitularesToUsersSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $rol = Role::query()->where('slug', 'responsable')->first();

        Titular::query()->each(function (Titular $titular) use ($rol): void {
            $slug = Str::lower(Str::ascii($titular->nombre));
            $slug = trim((string) preg_replace('/[^a-z0-9]+/', '.', $slug), '.');
            $email = $slug.'@correspondencia.test';

            $user = User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => $titular->nombre,
                    'password' => 'password',
                    'activo' => true,
                    'area_id' => $titular->area_id,
                ],
            );

            if ($rol) {
                $user->roles()->syncWithoutDetaching([$rol->id]);
            }

            $titular->update(['user_id' => $user->id]);
            $user->update(['titular_id' => null]);
        });
    }
}
