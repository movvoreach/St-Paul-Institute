<?php

namespace Tests\Feature;

use App\Models\CourseCategory;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Course category create / edit: pages open, names stay unique. */
class CourseCategoryFormTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->roles()->sync([Role::where('slug', 'super-admin')->firstOrFail()->id]);
    }

    public function test_create_and_edit_pages_open(): void
    {
        $category = CourseCategory::firstOrFail();

        $this->actingAs($this->admin)->get('/course-categories/create')->assertOk()->assertSee('existing-list', false);
        $this->actingAs($this->admin)->get("/course-categories/{$category->course_category_id}/edit")
            ->assertOk()->assertSee($category->category_name);
    }

    public function test_duplicate_names_are_refused(): void
    {
        $existing = CourseCategory::firstOrFail();

        $this->actingAs($this->admin)->post('/course-categories', ['category_name' => '  '.$existing->category_name.' '])
            ->assertSessionHasErrors('category_name');

        $this->actingAs($this->admin)->post('/course-categories', ['category_name' => 'Brand New Category'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('course_categories', ['category_name' => 'Brand New Category']);
    }

    public function test_a_category_keeps_its_own_name_when_edited(): void
    {
        [$first, $second] = CourseCategory::take(2)->get();

        $this->actingAs($this->admin)->put("/course-categories/{$first->course_category_id}", [
            'category_name' => $first->category_name, 'description' => 'Updated',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->put("/course-categories/{$first->course_category_id}", [
            'category_name' => $second->category_name,
        ])->assertSessionHasErrors('category_name');
    }
}
