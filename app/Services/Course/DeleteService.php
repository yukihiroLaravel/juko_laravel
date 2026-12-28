<?php

namespace App\Services\Course;

use App\Model\Attendance;
use App\Model\Course;
use App\Model\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use App\Services\Notification\DeleteService as NotificationDeleteService;

class DeleteService
{
    public function __construct(
        private readonly NotificationDeleteService $notificationDeleteService
    ) {}
    /**
     * 講座情報を削除
     *
     * @throws AuthorizationException
     */
    public function __invoke(Course $course): void
    {
        // 該当講座に受講生者がいる場合、削除不可
        if (Attendance::where('course_id', $course->id)->exists()) {
            throw new AuthorizationException('This course has already been taken by students.');
        }

        // 該当講座のお知らせを、受講生の確認済みの記録と併せて削除
        Notification::where('course_id', $course->id)
            ->get()
            ->each(fn (Notification $notification) => ($this->notificationDeleteService)($notification));
            
        // publicディレクトリに画像がある場合、削除
        $disk = Storage::disk('public');
        if ($disk->exists($course->image)) {
            $disk->delete($course->image);
        }

        // 講座データ削除
        $course->delete();
    }
}
