<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\CustomNotification;
use App\Models\NotificationComment;
use App\Models\UserDevice;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notificationService)
    {
    }

    public function index(Request $request)
    {
        $notifications = CustomNotification::with('creator')
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));
        return response()->json($notifications);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'type' => 'required|in:death,birthday,promotion,transfer,convention,general',
            'content_type' => 'nullable|in:text,image,image_with_text',
            'message' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'template_type' => 'required|in:death_template,other_template',
            'target_audience' => 'required|in:all,specific,center,local,role',
            'recipients' => 'nullable|array',
            'target_filters' => 'nullable|array',
            'send_email' => 'boolean',
            'send_push' => 'boolean',
            'send_sms' => 'boolean',
            'status' => 'nullable|in:draft,scheduled,sent',
            'scheduled_at' => 'nullable|date',
        ]);

        $data = $validated;
        $data['created_by'] = auth('api')->id() ?? auth()->id();
        if (array_key_exists('content_type', $data) && $data['content_type'] === null) {
            unset($data['content_type']);
        }

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('notifications', 'public');
            $data['image_path'] = $path;
        }

        $notification = CustomNotification::create($data);

        if (($data['status'] ?? 'draft') === 'sent') {
            $this->notificationService->send($notification);
        }

        return response()->json($notification, 201);
    }

    public function show(string $id)
    {
        $notification = CustomNotification::with(['creator', 'logs'])->findOrFail($id);
        return response()->json($notification);
    }

    public function update(Request $request, string $id)
    {
        $notification = CustomNotification::findOrFail($id);
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'type' => 'sometimes|required|in:death,birthday,promotion,transfer,convention,general',
            'content_type' => 'sometimes|nullable|in:text,image,image_with_text',
            'message' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'template_type' => 'sometimes|required|in:death_template,other_template',
            'target_audience' => 'sometimes|required|in:all,specific,center,local,role',
            'recipients' => 'nullable|array',
            'target_filters' => 'nullable|array',
            'send_email' => 'boolean',
            'send_push' => 'boolean',
            'send_sms' => 'boolean',
            'status' => 'nullable|in:draft,scheduled,sent',
            'scheduled_at' => 'nullable|date',
        ]);

        $data = $validated;
        if (array_key_exists('content_type', $data) && $data['content_type'] === null) {
            $data['content_type'] = 'text';
        }
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('notifications', 'public');
            $data['image_path'] = $path;
        }

        $notification->update($data);

        if (($data['status'] ?? $notification->status) === 'sent' && $notification->sent_at === null) {
            $this->notificationService->send($notification);
        }

        return response()->json($notification);
    }

    public function destroy(string $id)
    {
        $notification = CustomNotification::findOrFail($id);
        $notification->delete();
        return response()->json(['message' => 'Notification deleted successfully']);
    }

    public function sendNow(Request $request, string $id)
    {
        $notification = CustomNotification::findOrFail($id);
        $this->notificationService->send($notification);
        return response()->json(['message' => 'Notification sent successfully']);
    }

    public function registerDevice(Request $request)
    {
        $validated = $request->validate([
            'device_token' => 'required|string',
            'device_type' => 'nullable|in:android,ios,web',
            'device_id' => 'nullable|string',
        ]);

        $user = $request->user();
        UserDevice::updateOrCreate(
            ['device_token' => $validated['device_token']],
            [
                'user_id' => $user->id,
                'device_type' => $validated['device_type'] ?? null,
                'device_id' => $validated['device_id'] ?? null,
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );

        return response()->json(['message' => 'Device registered successfully']);
    }

    public function templates()
    {
        $templates = \App\Models\NotificationTemplate::where('is_active', true)->get();
        return response()->json($templates);
    }

    public function comments(string $id)
    {
        $notification = CustomNotification::findOrFail($id);

        $comments = $notification->comments()
            ->with('user:id,name')
            ->latest()
            ->take(100)
            ->get()
            ->map(fn (NotificationComment $entry) => [
                'id' => $entry->id,
                'comment' => $entry->comment,
                'user_id' => $entry->user_id,
                'user_name' => $entry->user?->name ?? 'Member',
                'created_at' => $entry->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $comments]);
    }

    public function storeComment(Request $request, string $id)
    {
        $notification = CustomNotification::findOrFail($id);

        $validated = $request->validate([
            'comment' => 'required|string|max:1000',
        ]);

        $userId = auth('api')->id() ?? $request->user()?->id ?? auth()->id();

        $entry = $notification->comments()->create([
            'user_id' => $userId,
            'comment' => trim($validated['comment']),
        ]);

        $entry->load('user:id,name');

        return response()->json([
            'data' => [
                'id' => $entry->id,
                'comment' => $entry->comment,
                'user_id' => $entry->user_id,
                'user_name' => $entry->user?->name ?? 'Member',
                'created_at' => $entry->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function destroyComment(Request $request, string $id, string $commentId)
    {
        $entry = NotificationComment::where('custom_notification_id', $id)
            ->findOrFail($commentId);

        $userId = auth('api')->id() ?? $request->user()?->id ?? auth()->id();

        if ((int) $entry->user_id !== (int) $userId) {
            return response()->json(['message' => 'You can only delete your own comments.'], 403);
        }

        $entry->delete();

        return response()->json(['message' => 'Comment deleted.']);
    }
}
