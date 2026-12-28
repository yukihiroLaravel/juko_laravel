<?php

namespace Tests\Feature\Api\Instructor\Course;

use App\Model\Attendance;
use App\Model\Chapter;
use App\Model\Course;
use App\Model\CourseDeadline;
use App\Model\Instructor;
use App\Model\Lesson;
use App\Model\ManageInstructor;
use App\Model\Notification;
use App\Model\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_マネージャーで講座削除する(): void
    {
        // Arrange — マネージャー自身の講座（受講生なし）
        $manager = Instructor::factory()->create();
        $course = Course::factory()->create(['instructor_id' => $manager->id]);
        $this->actingAs($manager, 'instructor');

        // Act
        $response = $this->deleteJson(route('instructor.courses.delete', ['course_id' => $course->id]));

        // Assert
        $response->assertStatus(200);
        $this->assertSoftDeleted('courses', [
            'id' => $course->id,
        ]);
    }

    /** AC-AUTHZ-002 */
    public function test_マネージャーで配下の講師の講座削除する(): void
    {
        // Arrange
        $manager = Instructor::factory()->create();
        $subordinate = Instructor::factory()->create(['type' => 'instructor']);
        ManageInstructor::factory()->create([
            'manager_id' => $manager->id,
            'instructor_id' => $subordinate->id,
        ]);
        $course = Course::factory()->create(['instructor_id' => $subordinate->id]);
        $this->actingAs($manager, 'instructor');

        // Act
        $response = $this->deleteJson(route('instructor.courses.delete', ['course_id' => $course->id]));

        // Assert
        $response->assertStatus(200);
        $this->assertSoftDeleted('courses', [
            'id' => $course->id,
        ]);
    }

    /** AC-AUTHOR-016 */
    public function test_講座を削除するとチャプターとレッスンと受講期限も削除される(): void
    {
        // Arrange — 受講生がいない講座
        $instructor = Instructor::factory()->create(['type' => 'instructor']);
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $chapter = Chapter::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['chapter_id' => $chapter->id]);
        CourseDeadline::factory()->create(['course_id' => $course->id]);
        $this->actingAs($instructor, 'instructor');

        // Act
        $response = $this->deleteJson(route('instructor.courses.delete', ['course_id' => $course->id]));

        // Assert
        $response->assertStatus(200);
        $this->assertSoftDeleted('courses', ['id' => $course->id]);
        $this->assertSoftDeleted('chapters', ['id' => $chapter->id]);
        $this->assertSoftDeleted('lessons', ['id' => $lesson->id]);
        $this->assertDatabaseMissing('course_deadlines', ['course_id' => $course->id]);
    }

    /** AC-AUTHOR-016, AC-NOTIF-013 */
    public function test_講座を削除するとその講座のお知らせと確認済みの記録だけが削除される(): void
    {
        // Arrange - 削除する講座と、残す講座のそれぞれにお知らせと確認済みの記録がある
        $instructor = Instructor::factory()->create(['type' => 'instructor']);
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $otherCourse = Course::factory()->create(['instructor_id' => $instructor->id]);
        $notification = Notification::factory()->create(['course_id' => $course->id, 'instructor_id' => $instructor->id]);
        $otherNotification = Notification::factory()->create(['course_id' => $otherCourse->id, 'instructor_id' => $instructor->id]);
        $student = Student::factory()->create();
        $notification->students()->attach($student->id);
        $otherNotification->students()->attach($student->id);
        $this->actingAs($instructor, 'instructor');

        // Act
        $response = $this->deleteJson(route('instructor.courses.delete', ['course_id' => $course->id]));

        // Assert
        $response->assertStatus(200);
        $this->assertSoftDeleted('notifications', ['id' => $notification->id]);
        $this->assertDatabaseMissing('viewed_once_notifications', ['notification_id' => $notification->id]);
        $this->assertNotSoftDeleted('notifications', ['id' => $otherNotification->id]);
        $this->assertDatabaseHas('viewed_once_notifications', ['notification_id' => $otherNotification->id]);
    }

    /** AC-AUTHOR-016 */
    public function test_講座を削除すると非公開や掲示期間外のお知らせも削除される(): void
    {
        // Arrange
        $instructor = Instructor::factory()->create(['type' => 'instructor']);
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $private = Notification::factory()->create([
            'course_id' => $course->id,
            'instructor_id' => $instructor->id,
            'status' => 'private',
        ]);
        $ended = Notification::factory()->create([
            'course_id' => $course->id,
            'instructor_id' => $instructor->id,
            'start_date' => now()->subDays(10),
            'end_date' => now()->subDays(5),
        ]);
        $this->actingAs($instructor, 'instructor');

        // Act
        $response = $this->deleteJson(route('instructor.courses.delete', ['course_id' => $course->id]));

        // Assert
        $response->assertStatus(200);
        $this->assertSoftDeleted('notifications', ['id' => $private->id]);
        $this->assertSoftDeleted('notifications', ['id' => $ended->id]);
    }

    /** AC-AUTHOR-016 */
    public function test_お知らせのある講座を削除してもお知らせ一覧を取得できる(): void
    {
        // Arrange
        $instructor = Instructor::factory()->create(['type' => 'instructor']);
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $otherCourse = Course::factory()->create(['instructor_id' => $instructor->id]);
        Notification::factory()->create(['course_id' => $course->id, 'instructor_id' => $instructor->id]);
        $otherNotification = Notification::factory()->create(['course_id' => $otherCourse->id, 'instructor_id' => $instructor->id]);
        $this->actingAs($instructor, 'instructor');
        $this->deleteJson(route('instructor.courses.delete', ['course_id' => $course->id]))->assertStatus(200);

        // Act
        $response = $this->getJson(route('instructor.notifications.index'));

        // Assert
        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.notification_id', $otherNotification->id);
    }

    /** AC-AUTHZ-001, AC-AUTHZ-003 */
    #[DataProvider('instructorTypeProvider')]
    public function test_担当でも配下でもない講師の講座は削除できない(string $type): void
    {
        // Arrange — 操作者の担当でも配下でもない講師の講座
        $operator = Instructor::factory()->create(['type' => $type]);
        $otherInstructor = Instructor::factory()->create();
        $course = Course::factory()->create(['instructor_id' => $otherInstructor->id]);
        $this->actingAs($operator, 'instructor');

        // Act
        $response = $this->deleteJson(route('instructor.courses.delete', ['course_id' => $course->id]));

        // Assert
        $response->assertStatus(403);
        $response->assertJson([
            'message' => 'This action is unauthorized.',
        ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function instructorTypeProvider(): array
    {
        return [
            'マネージャー' => ['manager'],
            '講師' => ['instructor'],
        ];
    }

    /** AC-AUTHOR-015 */
    public function test_受講生がいる講座は削除できない(): void
    {
        // Arrange
        $instructor = Instructor::factory()->create();
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        Attendance::factory()->create(['course_id' => $course->id]);
        $this->actingAs($instructor, 'instructor');

        // Act
        $response = $this->deleteJson(route('instructor.courses.delete', ['course_id' => $course->id]));

        // Assert
        $response->assertStatus(403);
        $response->assertJson([
            'message' => 'This course has already been taken by students.',
        ]);
    }

    public function test_講座の指定が数値でないと削除できない(): void
    {
        // Arrange
        $manager = Instructor::factory()->create();
        $this->actingAs($manager, 'instructor');

        // Act
        $response = $this->deleteJson(route('instructor.courses.delete', ['course_id' => 'aaa']));

        // Assert
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['course_id']);
    }

    /** AC-COMMON-015 */
    public function test_削除の途中で失敗するとチャプターとレッスンと受講期限も元のまま残る(): void
    {
        // Arrange — 子を消したあと、講座を消すクエリの直後に失敗させる
        $instructor = Instructor::factory()->create(['type' => 'instructor']);
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $chapter = Chapter::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['chapter_id' => $chapter->id]);
        CourseDeadline::factory()->create(['course_id' => $course->id]);
        $this->failAfterQuery('update "courses"');
        $this->actingAs($instructor, 'instructor');

        // Act
        $response = $this->deleteJson(route('instructor.courses.delete', ['course_id' => $course->id]));

        // Assert
        $response->assertStatus(500);
        $this->assertNotSoftDeleted('courses', ['id' => $course->id]);
        $this->assertNotSoftDeleted('chapters', ['id' => $chapter->id]);
        $this->assertNotSoftDeleted('lessons', ['id' => $lesson->id]);
        $this->assertDatabaseHas('course_deadlines', ['course_id' => $course->id]);
    }

    /** AC-COMMON-015 */
    public function test_削除の途中で失敗するとお知らせと確認済みの記録も元のまま残る(): void
    {
        // Arrange - お知らせを消したあと、講座を消すクエリの直後に失敗させる
        $instructor = Instructor::factory()->create(['type' => 'instructor']);
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $notification = Notification::factory()->create(['course_id' => $course->id, 'instructor_id' => $instructor->id]);
        $student = Student::factory()->create();
        $notification->students()->attach($student->id);
        $this->failAfterQuery('update "courses"');
        $this->actingAs($instructor, 'instructor');

        // Act
        $response = $this->deleteJson(route('instructor.courses.delete', ['course_id' => $course->id]));

        // Assert
        $response->assertStatus(500);
        $this->assertNotSoftDeleted('courses', ['id' => $course->id]);
        $this->assertNotSoftDeleted('notifications', ['id' => $notification->id]);
        $this->assertDatabaseHas('viewed_once_notifications', ['notification_id' => $notification->id]);
    }
}
