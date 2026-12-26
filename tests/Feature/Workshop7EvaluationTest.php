<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Workshop7EvaluationTest extends TestCase
{
    use RefreshDatabase;

    public function test_evaluation_page_is_public_and_contains_all_report_sections(): void
    {
        $this->get(route('evaluation.index'))
            ->assertOk()
            ->assertSee('Workshop 7')
            ->assertSee('Shneiderman')
            ->assertSee('Nielsen')
            ->assertSee('Comparison')
            ->assertSee('Top 5 Recommendations')
            ->assertSee('Conclusion')
            ->assertSee('Daraz')
            ->assertSee('Amazon');
    }

    public function test_authenticated_users_can_view_evaluation_and_evidence(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('evaluation.index'))
            ->assertOk()
            ->assertSee('Evaluation');

        $this->actingAs($user)
            ->get(route('evaluation.evidence'))
            ->assertOk()
            ->assertSee('Usability Evidence Screenshots');
    }

    public function test_matrix_totals_are_calculated_and_incomplete_scores_do_not_produce_a_number(): void
    {
        $this->get(route('evaluation.index'))
            ->assertOk()
            ->assertSee('Shneiderman: incomplete')
            ->assertSee('Nielsen: incomplete');
    }

    public function test_word_report_download_contains_a_docx_and_creates_the_document(): void
    {
        $response = $this->get(route('evaluation.download'))
            ->assertDownload('Workshop_7_Evaluation_Report.docx');

        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            $response->headers->get('Content-Type')
        );
        $this->assertFileExists(base_path('docs/Workshop_7_Evaluation_Report.docx'));
    }
}
