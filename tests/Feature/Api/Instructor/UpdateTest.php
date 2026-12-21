<?php

namespace Tests\Feature\Api\Instructor;

use App\Model\Instructor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\TestCase;

class UpdateTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_講師の情報を更新できる(): void
    {
        // Arrange
        $instructor = Instructor::factory()->create(['profile_image' => 'instructor/dummy.jpg']);
        $this->actingAs($instructor, 'instructor');

        $file = UploadedFile::fake()->image('test.jpg');

        // Act
        $response = $this->post(route('instructor.update'), [
            'nick_name' => 'test',
            'last_name' => 'test',
            'first_name' => 'test',
            'email' => 'test_update@exmaple.com',
            'profile_image' => $file,
        ]);

        // Assert
        $response->assertStatus(200);
        $this->assertDatabaseHas('instructors', [
            'id' => $instructor->id,
            'nick_name' => 'test',
            'last_name' => 'test',
            'first_name' => 'test',
            'email' => 'test_update@exmaple.com',
        ]);
    }

    public function test_入力がすべて空のときは講師の情報を更新できない(): void
    {
        // Arrange
        $instructor = Instructor::factory()->create();
        $this->actingAs($instructor, 'instructor');

        // Act
        $response = $this->post(route('instructor.update'), [
            'nick_name' => '',
            'last_name' => '',
            'first_name' => '',
            'email' => '',
            'profile_image' => '',
        ]);

        // Assert
        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'nick_name',
            'last_name',
            'first_name',
            'email',
            'profile_image',
        ]);
    }

    /** AC-ACCOUNT-032 */
    public function test_プロフィール画像が未設定の講師は画像を登録できる(): void
    {
        // Arrange
        $instructor = Instructor::factory()->create(['profile_image' => null]);
        $this->actingAs($instructor, 'instructor');

        $file = UploadedFile::fake()->image('test.jpg');

        // Act
        $response = $this->post(route('instructor.update'), [
            'nick_name' => 'test',
            'last_name' => 'test',
            'first_name' => 'test',
            'email' => 'test_update@example.com',
            'profile_image' => $file,
        ]);

        // Assert
        $response->assertStatus(200);
        $instructor->refresh();
        Storage::disk('public')->assertExists($instructor->profile_image);
    }
}
