<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class Permission extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'display_name',
        'group',
    ];

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'permission_role');
    }

    /**
     * Register every permission referenced by a `permission:` route middleware.
     * Existing permissions are left untouched. Returns how many were newly created.
     */
    public static function syncFromRoutes(): int
    {
        $names = [];

        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && Str::startsWith($middleware, 'permission:')) {
                    $name = Str::after($middleware, 'permission:');

                    if ($name !== '') {
                        $names[] = $name;
                    }
                }
            }
        }

        $added = 0;

        foreach (array_unique($names) as $name) {
            $permission = static::firstOrCreate(
                ['name' => $name],
                [
                    'display_name' => ucwords(str_replace(['-', '.'], ' ', $name)),
                    'group' => ucfirst(explode('.', $name)[0] ?: 'General'),
                ]
            );

            if ($permission->wasRecentlyCreated) {
                $added++;
            }
        }

        return $added;
    }
}
