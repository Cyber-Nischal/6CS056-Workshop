<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\PhpWord;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class Workshop7EvaluationController extends Controller
{
    public function index(): View
    {
        $data = $this->data();
        $data['totals'] = [
            'daraz' => $this->siteTotals($data['sites']['daraz']),
            'amazon' => $this->siteTotals($data['sites']['amazon']),
        ];

        return view('evaluation.index', $data);
    }

    public function evidence(): View
    {
        $data = $this->data();

        $screenshots = collect(File::files(public_path('evidence/workshop7')))
            ->sortBy(fn ($file): string => $file->getFilename())
            ->map(fn ($file): array => [
                'name' => $file->getFilename(),
                'url' => '/evidence/workshop7/'.$file->getFilename(),
            ])
            ->values()
            ->all();

        return view('evaluation.evidence', [
            'title' => $data['title'],
            'screenshots' => $screenshots,
        ]);
    }

    public function download(): BinaryFileResponse
    {
        $data = $this->data();
        $path = base_path('docs/Workshop_7_Evaluation_Report.docx');

        File::ensureDirectoryExists(dirname($path));
        $this->writeWordReport($path, $data);

        return response()->download(
            $path,
            'Workshop_7_Evaluation_Report.docx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        $path = resource_path('data/workshop7.json');
        $json = file_get_contents($path);

        if ($json === false) {
            abort(500, 'Workshop 7 evaluation data could not be loaded.');
        }

        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $site
     * @return array{shneiderman: int|string, nielsen: int|string}
     */
    private function siteTotals(array $site): array
    {
        return [
            'shneiderman' => $this->matrixTotal($site['shneiderman'], 40),
            'nielsen' => $this->matrixTotal($site['nielsen'], 50),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function matrixTotal(array $rows, int $maximum): int|string
    {
        foreach ($rows as $row) {
            if (! isset($row['score']) || $row['score'] === null) {
                return 'incomplete';
            }
        }

        $total = array_sum(array_map(
            fn (array $row): int => (int) $row['score'],
            $rows
        ));

        return "{$total}/{$maximum}";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function writeWordReport(string $path, array $data): void
    {
        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(10);

        $titleSection = $phpWord->addSection();
        $titleSection->addTitle('Workshop 7: Usability Evaluation', 1);
        $titleSection->addText("Name: {$data['placeholders']['name']}");
        $titleSection->addText("Student ID: {$data['placeholders']['student_id']}");
        $titleSection->addText("Module: {$data['placeholders']['module']}");
        $titleSection->addText("Date: {$data['placeholders']['date']}");
        $titleSection->addTitle('Introduction', 2);
        $titleSection->addText($data['introduction']);
        $titleSection->addTitle('Method', 2);
        $titleSection->addText($data['method']);

        foreach (['daraz', 'amazon'] as $siteKey) {
            $site = $data['sites'][$siteKey];
            $totals = $this->siteTotals($site);

            $section = $phpWord->addSection(['orientation' => 'landscape']);
            $section->addTitle($site['name'].' Evaluation', 1);

            $this->addMatrix(
                $phpWord,
                $section,
                'Shneiderman\'s Eight Golden Rules',
                $data['shneiderman'],
                $site['shneiderman'],
                $totals['shneiderman']
            );

            $this->addMatrix(
                $phpWord,
                $section,
                'Nielsen\'s Ten Usability Heuristics',
                $data['nielsen'],
                $site['nielsen'],
                $totals['nielsen']
            );

            $section->addTitle('Strengths', 2);
            foreach ($site['strengths'] as $strength) {
                $section->addListItem($strength);
            }

            $section->addTitle('Weaknesses', 2);
            foreach ($site['weaknesses'] as $weakness) {
                $section->addListItem($weakness);
            }
        }

        $section = $phpWord->addSection(['orientation' => 'landscape']);
        $section->addTitle('Comparison and Recommendations', 1);
        $section->addText($data['comparison']);
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => 'BEBEBE']);
        $header = $table->addRow();
        $header->getStyle()->setTblHeader(true);
        foreach (['Rank', 'Site', 'Recommendation', 'Evidence'] as $heading) {
            $header->addCell(2400)->addText($heading);
        }
        foreach ($data['recommendations'] as $recommendation) {
            $row = $table->addRow();
            $row->addCell(700)->addText((string) $recommendation['rank']);
            $row->addCell(1500)->addText($recommendation['site']);
            $row->addCell(5200)->addText($recommendation['recommendation']);
            $row->addCell(4300)->addText($recommendation['evidence']);
        }

        $section->addTitle('Conclusion', 2);
        $section->addText($data['conclusion']);
        $section->addTitle('Evidence Screenshots', 2);

        foreach (File::files(public_path('evidence/workshop7')) as $file) {
            $section->addText($file->getFilename());
        }

        $phpWord->save($path, 'Word2007');
    }

    /**
     * @param  array<int, array<string, mixed>>  $definitions
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function addMatrix(
        PhpWord $phpWord,
        Section $section,
        string $title,
        array $definitions,
        array $rows,
        int|string $total
    ): void {
        $section->addTitle($title, 2);
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => 'BEBEBE']);
        $header = $table->addRow();
        $header->getStyle()->setTblHeader(true);
        foreach (['No.', 'Rule / Heuristic', 'Criteria', 'Score', 'Observation / Evidence', 'Suggestion'] as $heading) {
            $header->addCell(1400)->addText($heading);
        }

        foreach ($rows as $row) {
            $definition = $definitions[(int) $row['number'] - 1];
            $score = $row['score'] ?? null;
            $tableRow = $table->addRow();
            $tableRow->addCell(700)->addText((string) $row['number']);
            $tableRow->addCell(2300)->addText($definition['name']);
            $tableRow->addCell(3200)->addText($definition['criteria']);
            $tableRow->addCell(900)->addText($score === null ? 'NEEDS MANUAL CHECK' : (string) $score);
            $tableRow->addCell(4300)->addText($row['observation']."\n".$row['evidence']);
            $tableRow->addCell(4300)->addText($row['suggestion']);
        }

        $section->addText("Total: {$total}");
    }
}
