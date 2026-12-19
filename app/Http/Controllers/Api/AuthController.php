<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\Permission;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function test()
    {
        return response()->json([
            'status' => true,
            'message' => 'hello',
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        // dd($request);
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            // 'device_name' => ['nullable', 'string', 'max:255'],
        ]);
         $user = User::with([
        'role',
        'institute.configuration'
    ])->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }
        $user->loadMissing('institute');

if ($user->institute_id && (!$user->institute || !$user->institute->isActive())) {
    return response()->json([
        'status'  => false,
        'code'    => 'institute_inactive',
        'message' => $user->institute
            ? $user->institute->inactiveMessage()
            : 'Your institute is no longer active.',
    ], 403);
}
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
    'token' => $token,
    'message' => 'successfully login',
    'token_type' => 'Bearer',
    'user' => $user,
] + $this->permissionPayload($user));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

   public function me(Request $request): JsonResponse
{
    return response()->json([
        'user' => $request->user()->load('role'),
    ] + $this->permissionPayload($request->user()));
}
public function permissions(Request $request)
{
    $user  = $request->user()->load('role');
    $table = (new Permission)->getTable();
 
    // The Super Admin can do everything
    if ($user->role?->role_name === 'system_admin') {
        return response()->json([
            'is_system_admin' => true,
            'permissions'     => Permission::pluck('name')->values(),
        ]);
    }
 
    // 1. What the role gives
    $allowed = $user->role
        ? $user->role->permissions()->pluck("{$table}.name")->all()
        : [];
 
    // 2. Per-user rows win over the role (allowed = 0 blocks, allowed = 1 grants)
    $overrides = DB::table('permission_user')
        ->join($table, "{$table}.id", '=', 'permission_user.permission_id')
        ->where('permission_user.user_id', $user->id)
        ->pluck('permission_user.allowed', "{$table}.name");
 
    foreach ($overrides as $name => $flag) {
        if ($flag) {
            $allowed[] = $name;
        } else {
            $allowed = array_diff($allowed, [$name]);
        }
    }
 
    return response()->json([
        'is_system_admin' => false,
        'permissions'     => array_values(array_unique($allowed)),
    ]);
}
 
private function permissionPayload(User $user): array
{
    $user->loadMissing('role');
    $isSystemAdmin = $user->role?->role_name === 'system_admin';

    return [
        'is_system_admin' => $isSystemAdmin,
        'permissions' => ($isSystemAdmin || ! $user->role)
            ? []
            : $user->role->permissions()->pluck('permissions.name')->values(),
    ];
}
}


 

















