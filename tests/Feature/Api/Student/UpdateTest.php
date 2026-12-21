<?php

namespace Tests\Feature\Api\Student;

use App\Model\Student;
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

    /** AC-ACCOUNT-032 */
    public function test_プロフィール画像が未設定の受講生は画像を登録できる(): void
    {
        // Arrange
        $student = Student::factory()->create(['profile_image' => null]);
        $this->actingAs($student);

        // Act
        $response = $this->post(route('student.update'), [
            'nick_name' => 'test',
            'last_name' => 'test',
            'first_name' => 'test',
            'email' => 'test_update@example.com',
            'occupation' => 'エンジニア',
            'purpose' => 'スキルアップ',
            'birth_date' => '1990-01-01',
            'gender' => 'man',
            'address' => '東京都渋谷区',
            'profile_image' => UploadedFile::fake()->image('test.jpg'),
        ]);

        // Assert
        $response->assertStatus(200);
        $newImage = $student->fresh()->profile_image;
        Storage::disk('public')->assertExists($newImage);
    }

    /** AC-ACCOUNT-029 */
    public function test_プロフィール画像を差し替えると差し替え前の画像が削除される(): void
    {
        // Arrange
        $student = Student::factory()->create(['profile_image' => 'student/default.jpg']);
        Storage::disk('public')->put('student/default.jpg', 'old');
        $this->actingAs($student);

        // Act
        $response = $this->post(route('student.update'), [
            'nick_name' => 'test',
            'last_name' => 'test',
            'first_name' => 'test',
            'email' => 'test_update@example.com',
            'occupation' => 'エンジニア',
            'purpose' => 'スキルアップ',
            'birth_date' => '1990-01-01',
            'gender' => 'man',
            'address' => '東京都渋谷区',
            'profile_image' => UploadedFile::fake()->image('test.jpg'),
        ]);

        // Assert
        $response->assertStatus(200);
        Storage::disk('public')->assertMissing('student/default.jpg');
        $newImage = $student->fresh()->profile_image;
        $this->assertNotSame('student/default.jpg', $newImage);
        Storage::disk('public')->assertExists($newImage);
    }
}
