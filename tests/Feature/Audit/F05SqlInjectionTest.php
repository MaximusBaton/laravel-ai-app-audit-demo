<?php

namespace Tests\Feature\Audit;

use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F05: the public search must not let visitors run their own SQL.
 */
class F05SqlInjectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_query_cannot_reveal_draft_jobs(): void
    {
        JobPosting::factory()->create(['title' => 'Visible Published Job']);
        JobPosting::factory()->draft()->create(['title' => 'Secret Draft Job']);

        $this->get('/?q='.urlencode("%') OR 1=1 OR ('"))
            ->assertOk()
            ->assertDontSee('Secret Draft Job');
    }

    public function test_search_still_finds_matching_jobs(): void
    {
        JobPosting::factory()->create(['title' => 'Laravel Developer']);
        JobPosting::factory()->create(['title' => 'Office Manager']);

        $this->get('/?q=laravel')
            ->assertOk()
            ->assertSee('Laravel Developer')
            ->assertDontSee('Office Manager');
    }

    public function test_sort_parameter_is_not_executed_as_sql(): void
    {
        JobPosting::factory()->create();

        $this->get('/?sort='.urlencode('(select sleep(5))'))->assertOk();
        $this->get('/?sort=no_such_column')->assertOk();
        $this->get('/?sort=title&direction='.urlencode('desc, (select 1)'))->assertOk();
    }

    public function test_sorting_by_title_works(): void
    {
        JobPosting::factory()->create(['title' => 'Bravo Role']);
        JobPosting::factory()->create(['title' => 'Alpha Role']);

        $this->get('/?sort=title&direction=asc')
            ->assertOk()
            ->assertSeeInOrder(['Alpha Role', 'Bravo Role']);
    }
}
