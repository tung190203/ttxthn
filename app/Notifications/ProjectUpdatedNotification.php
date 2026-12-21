<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Project;

class ProjectUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $project;
    protected $updateMessage;

    /**
     * Create a new notification instance.
     */
    public function __construct(Project $project, $updateMessage = 'đã có cập nhật mới')
    {
        $this->project = $project;
        $this->updateMessage = $updateMessage;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];
        $emailEnabled = method_exists($notifiable, 'getNotificationPreference')
            ? $notifiable->getNotificationPreference('email_enabled', true)
            : true;

        if ($emailEnabled) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    protected function resolveProjectName(): string
    {
        $name = $this->project->getTranslation('name', app()->getLocale(), false);
        if (empty($name)) {
            $name = $this->project->name;
        }
        if (is_array($name)) {
            $name = $name[app()->getLocale()] ?? $name['vi'] ?? $name['en'] ?? reset($name) ?? '';
        }
        return (string) $name;
    }

    protected function resolveProjectSlug(): string
    {
        $slug = $this->project->getTranslation('slug', app()->getLocale(), false);
        if (empty($slug)) {
            $slug = $this->project->slug;
        }
        if (is_array($slug)) {
            $slug = $slug[app()->getLocale()] ?? $slug['vi'] ?? $slug['en'] ?? reset($slug) ?? 'untitled';
        }
        return (string) ($slug ?: 'untitled');
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $projectName = $this->resolveProjectName();
        $url = route('project_detail', ['slug' => $this->resolveProjectSlug()]);
        
        return (new MailMessage)
            ->subject('Thông báo cập nhật dự án: ' . $projectName)
            ->view('emails.project-updated', [
                'project' => $this->project,
                'guest' => $notifiable,
                'updateMessage' => $this->updateMessage,
                'url' => $url
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $projectName = $this->resolveProjectName();

        return [
            'project_id' => $this->project->id,
            'project_name' => $projectName,
            'message' => 'Dự án "' . $projectName . '" ' . $this->updateMessage,
            'url' => route('project_detail', ['slug' => $this->resolveProjectSlug()]),
        ];
    }
}
