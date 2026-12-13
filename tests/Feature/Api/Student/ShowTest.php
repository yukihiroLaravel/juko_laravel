<?php

namespace Tests\Feature\Api\Student;

use Illuminate\Foundation\Testing\WithFaker;
use App\Model\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     */
    public function test_生年月日がある受講生は生年月日を年月日の形式で取得できる(): void
    {
        // Arrange
        $student = Student::factory()->create(['birth_date' => '1990-01-01']);
        $this->actingAs($student);

        // Act
        $response = $this->getJson(route('student.show'));

        // Assert
        $response->assertStatus(200);
        $response->assertJsonPath('data.birth_date', '1990/01/01');
    }

    public function test_生年月日が登録されていない受講生は生年月日なしで取得できる(): void
    {
        // Arrange
        $student = Student::factory()->create(['birth_date' => null]);
        $this->actingAs($student);

        // Act
        $response = $this->getJson(route('student.show'));
        $this->assertArrayHasKey('birth_date', $response->json('data'));
        $response->assertJsonPath('data.birth_date', null);
    }
}