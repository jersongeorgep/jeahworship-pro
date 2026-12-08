<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomNotification;
use App\Models\NotificationComment;
use App\Models\NotificationTemplate;
use App\Models\User;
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
        $this->decodeJsonFields($request);

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'type' => 'required|in:death,birthday,promotion,transfer,convention,general',
            'content_type' => 'nullable|in:text,image,image_with_text',
            'message' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'template_id' => 'nullable|integer|exists:notification_templates,id',
            'template_type' => 'required|in:death_template,other_template',
            'subject' => 'nullable|string|max:255',
            'email_body' => 'nullable|string',
            'push_body' => 'nullable|string',
            'sms_body' => 'nullable|string',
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
        $data['created_by'] = auth()->id();
        if (array_key_exists('content_type', $data) && $data['content_type'] === null) {
            unset($data['content_type']);
        }
        $this->fillFromTemplate($data);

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
        $notification = CustomNotification::with([
            'creator',
            'logs',
            'template',
            'comments' => fn ($query) => $query->with('user:id,name,email')->latest(),
        ])->findOrFail($id);

        return response()->json($notification);
    }

    public function comments(string $id)
    {
        $notification = CustomNotification::findOrFail($id);

        $comments = $notification->comments()
            ->with('user:id,name,email')
            ->latest()
            ->get()
            ->map(fn (NotificationComment $entry) => [
                'id' => $entry->id,
                'comment' => $entry->comment,
                'user_id' => $entry->user_id,
                'user' => $entry->user ? [
                    'id' => $entry->user->id,
                    'name' => $entry->user->name,
                    'email' => $entry->user->email,
                ] : null,
                'created_at' => $entry->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $comments]);
    }

    public function destroyComment(string $id, string $commentId)
    {
        $entry = NotificationComment::where('custom_notification_id', $id)
            ->findOrFail($commentId);
        $entry->delete();

        return response()->json(['message' => 'Comment deleted.']);
    }

    public function preview(string $id)
    {
        $notification = CustomNotification::findOrFail($id);

        $sampleUser = auth()->user() ?? User::with('profile')->first();

        if ($sampleUser && ! $sampleUser->relationLoaded('profile')) {
            $sampleUser->load('profile');
        }

        $data = $this->notificationService->buildMailData($sampleUser, $notification, $notification->subject);

        return response()
            ->view('emails.notification', $data)
            ->header('Content-Type', 'text/html');
    }

    public function update(Request $request, string $id)
    {
        $notification = CustomNotification::findOrFail($id);
        $this->decodeJsonFields($request);

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'type' => 'sometimes|required|in:death,birthday,promotion,transfer,convention,general',
            'content_type' => 'sometimes|nullable|in:text,image,image_with_text',
            'message' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'template_id' => 'nullable|integer|exists:notification_templates,id',
            'template_type' => 'sometimes|required|in:death_template,other_template',
            'subject' => 'nullable|string|max:255',
            'email_body' => 'nullable|string',
            'push_body' => 'nullable|string',
            'sms_body' => 'nullable|string',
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
        $this->fillFromTemplate($data);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('notifications', 'public');
            $data['image_path'] = $path;
        }

        $notification->update($data);

        if (($data['status'] ?? $notification->status) === 'sent' && $notification->sent_at === null) {
            $this->notificationService->send($notification);
        }

        return response()->json($notification->fresh());
    }

    public function destroy(string $id)
    {
        $notification = CustomNotification::findOrFail($id);
        $notification->delete();
        return response()->json(['message' => 'Notification deleted successfully']);
    }

    public function sendNow(string $id)
    {
        $notification = CustomNotification::findOrFail($id);
        $this->notificationService->send($notification);
        return response()->json(['message' => 'Notification sent successfully']);
    }

    public function templates(Request $request)
    {
        $templates = NotificationTemplate::where('is_active', true)
            ->when($request->get('type'), fn ($query, $type) => $query->where('type', $type))
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
        return response()->json($templates);
    }

    public function storeTemplate(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:death,birthday,promotion,transfer,convention,general',
            'template_for' => 'required|in:death_template,other_template',
            'subject' => 'nullable|string',
            'email_body' => 'nullable|string',
            'push_body' => 'nullable|string',
            'sms_body' => 'nullable|string',
            'placeholders' => 'nullable|array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $template = NotificationTemplate::create($validated);
        return response()->json($template, 201);
    }

    public function updateTemplate(Request $request, string $id)
    {
        $template = NotificationTemplate::findOrFail($id);
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|in:death,birthday,promotion,transfer,convention,general',
            'template_for' => 'sometimes|required|in:death_template,other_template',
            'subject' => 'nullable|string',
            'email_body' => 'nullable|string',
            'push_body' => 'nullable|string',
            'sms_body' => 'nullable|string',
            'placeholders' => 'nullable|array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $template->update($validated);
        return response()->json($template);
    }

    /**
     * FormData posts arrive with recipients/target_filters as JSON strings.
     */
    private function decodeJsonFields(Request $request): void
    {
        foreach (['recipients', 'target_filters'] as $field) {
            $value = $request->input($field);
            if (is_string($value)) {
                $decoded = json_decode($value, true);
                $request->merge([$field => is_array($decoded) ? $decoded : null]);
            }
        }
    }

    /**
     * When a template is chosen and channel bodies were left empty, inherit
     * the template content so notifications are never sent blank.
     */
    private function fillFromTemplate(array &$data): void
    {
        if (empty($data['template_id'])) {
            return;
        }

        $template = NotificationTemplate::find($data['template_id']);
        if (! $template) {
            return;
        }

        $data['template_type'] = $template->template_for;
        $data['subject'] = $data['subject'] ?? $template->subject;
        $data['email_body'] = $data['email_body'] ?? $template->email_body;
        $data['push_body'] = $data['push_body'] ?? $template->push_body;
        $data['sms_body'] = $data['sms_body'] ?? $template->sms_body;
    }
}
