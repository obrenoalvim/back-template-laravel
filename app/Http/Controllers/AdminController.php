<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\NoteResource;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Admin')]
class AdminController extends Controller
{
    #[OA\Get(
        path: '/api/admin/users',
        summary: 'List all users (admin only)',
        security: [['bearerAuth' => []]],
        tags: ['Admin'],
        responses: [
            new OA\Response(response: 200, description: 'User list'),
            new OA\Response(response: 403, description: 'Admin access required'),
        ],
    )]
    public function users(): JsonResponse
    {
        return response()->json([
            'users' => User::query()->select('id', 'name', 'email', 'role')->get(),
        ]);
    }

    #[OA\Get(
        path: '/api/admin/notes',
        summary: 'List all notes with their owner (admin only)',
        security: [['bearerAuth' => []]],
        tags: ['Admin'],
        responses: [
            new OA\Response(response: 200, description: 'Note list'),
            new OA\Response(response: 403, description: 'Admin access required'),
        ],
    )]
    public function notes(): JsonResponse
    {
        // with('user') eager loads owners in a fixed number of queries
        // regardless of note count — see AdminNotesQueryCountTest, which
        // pins that count so a future edit here can't regress into N+1.
        $notes = Note::query()->with('user:id,email')->get();

        return response()->json([
            'notes' => NoteResource::collection($notes),
        ]);
    }
}
