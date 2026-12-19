<?php
namespace App\Http\Controllers\Api\Teacher;
use App\Http\Controllers\Controller;
use App\Models\AiQuizGeneration;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\AI\DocumentProcessingService;
use App\Services\AI\QuizGenerationService;
use App\Services\AI\QuizValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Models\Quiz;
use App\Models\Question;
use App\Models\Option;
use Throwable;
use App\Jobs\GenerateAiQuizJob;
use App\Services\AI\GeneratesUniqueQuestions;

class AIQuizGenerationController extends Controller
{
    use GeneratesUniqueQuestions;
public function generate(Request $request, DocumentProcessingService $documentProcessor)
{
    set_time_limit(300);
    ini_set('max_execution_time', '300');

    $validated = $request->validate([
        'class_id' => 'required|integer|exists:classes,id',
        'subject_id' => 'required|integer|exists:subjects,id',
        'quiz_title' => 'required|string|max:255',
        'source_text' => 'nullable|required_without:source_file|string|max:500000',
        'source_file' => 'nullable|required_without:source_text|file|mimes:pdf,docx,txt,pptx|max:20480',
        'difficulty' => 'required|in:easy,medium,hard',
        'language' => 'required|string|max:50',
        'question_count' => 'required|integer|min:1|max:30',
        'total_marks' => 'required|integer|min:1',
        'pass_marks' => 'required|integer|min:0',
        'time_limit_minutes' => 'nullable|integer|min:1',
    ]);

    $teacher = $request->user();

    $class = SchoolClass::where('id', $validated['class_id'])
        ->where('institute_id', $teacher->institute_id)
        ->first();

    if (!$class) {
        return response()->json(['status' => false, 'message' => 'Class not found in your institute.'], 404);
    }

    $subject = Subject::where('id', $validated['subject_id'])
        ->where('institute_id', $teacher->institute_id)
        ->first();

    if (!$subject) {
        return response()->json(['status' => false, 'message' => 'Subject not found in your institute.'], 404);
    }

    $assigned = $teacher->teachingClasses()
        ->wherePivot('class_id', $class->id)
        ->wherePivot('subject_id', $subject->id)
        ->exists();

    if (!$assigned) {
        return response()->json(['status' => false, 'message' => 'You are not assigned to this class and subject.'], 403);
    }

    if ($validated['total_marks'] < $validated['question_count']) {
        return response()->json(['status' => false, 'message' => 'Total marks must be at least equal to the number of questions.'], 422);
    }

    if ($validated['pass_marks'] > $validated['total_marks']) {
        return response()->json(['status' => false, 'message' => 'Pass marks cannot exceed total marks.'], 422);
    }

    $filePath = null;
    $fileName = null;

    try {
        if ($request->hasFile('source_file')) {
            $file = $request->file('source_file');
            $filePath = $file->store('ai-quiz-sources');
            $fileName = $file->getClientOriginalName();

            try {
                $sourceText = $documentProcessor->extractText(Storage::path($filePath));
            } catch (\RuntimeException $e) {
                Storage::delete($filePath);
                return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
            }

            $sourceType = 'file';
        } else {
            $sourceText = trim(mb_convert_encoding($validated['source_text'], 'UTF-8', 'UTF-8'));
            $sourceType = 'text';

            if (mb_strlen($sourceText) < 50) {
                return response()->json([
                    'status' => false,
                    'message' => 'Please provide more educational text (at least a few sentences).',
                ], 422);
            }
        }

        $generation = AiQuizGeneration::create([
            'institute_id' => $teacher->institute_id,
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'quiz_title' => $validated['quiz_title'],
            'source_type' => $sourceType,
            'source_file_name' => $fileName,
            'source_file_path' => $filePath,
            'source_text' => $sourceText,
            'difficulty' => $validated['difficulty'],
            'language' => $validated['language'],
            'question_count' => $validated['question_count'],
            'total_marks' => $validated['total_marks'],
            'pass_marks' => $validated['pass_marks'],
            'time_limit_minutes' => $validated['time_limit_minutes'] ?? null,
            'status' => 'processing',
            'progress_message' => 'Reading your material…',
            'progress_percent' => 5,
        ]);

        GenerateAiQuizJob::dispatchAfterResponse($generation->id);

        return response()->json([
            'status' => true,
            'message' => 'Generation started.',
            'data' => ['id' => $generation->id],
        ], 202);

    } catch (Throwable $exception) {
        if ($filePath) {
            Storage::delete($filePath);
        }

        Log::error('AI quiz generation could not start', [
            'teacher_id' => $teacher->id,
            'error' => $exception->getMessage(),
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Unable to start quiz generation. Please try again.',
            'debug' => config('app.debug') ? $exception->getMessage() : null,
        ], 500);
    }
}

    public function show(Request $request, AiQuizGeneration $generation)
    {
        $teacher = $request->user();

        if (
            $generation->teacher_id != $teacher->id ||
            $generation->institute_id != $teacher->institute_id
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Draft not found.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'AI quiz draft fetched successfully.',
            'data' => $generation->load('draftQuestions.options'),
        ]);
    }

    public function destroy(Request $request, AiQuizGeneration $generation)
    {
        $teacher = $request->user();

        if (
            $generation->teacher_id != $teacher->id ||
            $generation->institute_id != $teacher->institute_id
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Draft not found.',
            ], 404);
        }

        if ($generation->generated_quiz_id !== null) {
            return response()->json([
                'status' => false,
                'message' => 'This draft has already been converted into a quiz.',
            ], 422);
        }

        if ($generation->source_file_path) {
            Storage::delete($generation->source_file_path);
        }

        $generation->delete();

        return response()->json([
            'status' => true,
            'message' => 'AI quiz draft deleted successfully.',
        ]);
    }
    
public function updateQuestion(Request $request, AiQuizGeneration $generation, int $question)
{
    $teacher = $request->user();

    if (
        $generation->teacher_id != $teacher->id ||
        $generation->institute_id != $teacher->institute_id
    ) {
        return response()->json([
            'status' => false,
            'message' => 'Draft not found.',
        ], 404);
    }

    if ($generation->status !== 'awaiting_review') {
        return response()->json([
            'status' => false,
            'message' => 'This draft cannot be edited.',
        ], 422);
    }

    $draftQuestion = $generation->draftQuestions()
        ->find($question);

    if (!$draftQuestion) {
        return response()->json([
            'status' => false,
            'message' => 'Question not found.',
        ], 404);
    }

    $validated = $request->validate([
        'question_text' => 'required|string|max:10000',
        'explanation' => 'nullable|string|max:10000',
        'options' => 'required|array|size:4',
        'options.*.id' => 'required|integer|distinct',
        'options.*.option_text' => 'required|string|max:1000',
        'options.*.is_correct' => 'required|boolean',
    ]);

    $correctCount = collect($validated['options'])
        ->filter(fn ($option) => filter_var(
            $option['is_correct'],
            FILTER_VALIDATE_BOOLEAN
        ))
        ->count();

    if ($correctCount !== 1) {
        return response()->json([
            'status' => false,
            'message' => 'Exactly one option must be correct.',
        ], 422);
    }

    $optionIds = collect($validated['options'])
        ->pluck('id')
        ->all();

    $existingOptionCount = $draftQuestion->options()
        ->whereIn('id', $optionIds)
        ->count();

    if ($existingOptionCount !== 4) {
        return response()->json([
            'status' => false,
            'message' => 'Invalid options supplied for this question.',
        ], 422);
    }

    try {
        $this->assertUniqueQuestionContent(
            [[
                'question' => $validated['question_text'],
                'options' => array_map(
                    fn ($option) => ['text' => $option['option_text']],
                    $validated['options']
                ),
            ]],
            $generation->draftQuestions()
                ->where('id', '!=', $draftQuestion->id)
                ->pluck('question_text')
                ->all()
        );
    } catch (Throwable $exception) {
        return response()->json([
            'status' => false,
            'message' => $exception->getMessage(),
        ], 422);
    }

    DB::transaction(function () use ($draftQuestion, $validated) {
        $draftQuestion->update([
            'question_text' => $validated['question_text'],
            'explanation' => $validated['explanation'] ?? null,
        ]);

        foreach ($validated['options'] as $option) {
            $draftQuestion->options()
                ->where('id', $option['id'])
                ->update([
                    'option_text' => $option['option_text'],
                    'is_correct' => filter_var(
                        $option['is_correct'],
                        FILTER_VALIDATE_BOOLEAN
                    ),
                ]);
        }
    });

    return response()->json([
        'status' => true,
        'message' => 'Draft question updated successfully.',
        'data' => $draftQuestion->load('options'),
    ]);
}


public function regenerateQuestion(
    Request $request,
    AiQuizGeneration $generation,
    int $question,
    QuizGenerationService $generator,
    QuizValidationService $validator
) {
    set_time_limit(300);
ini_set('max_execution_time', '300');
    $teacher = $request->user();

    if (
        $generation->teacher_id != $teacher->id ||
        $generation->institute_id != $teacher->institute_id
    ) {
        return response()->json([
            'status' => false,
            'message' => 'Draft not found.',
        ], 404);
    }

    if ($generation->status !== 'awaiting_review') {
        return response()->json([
            'status' => false,
            'message' => 'This draft cannot be modified.',
        ], 422);
    }

    $draftQuestion = $generation->draftQuestions()->find($question);

    if (!$draftQuestion) {
        return response()->json([
            'status' => false,
            'message' => 'Question not found.',
        ], 404);
    }

    try {
        $existingQuestions = $generation->draftQuestions()
            ->pluck('question_text')
            ->all();

        $response = $this->generateUniqueQuestions(
            $generator,
            $validator,
            $generation->source_text,
            1,
            $generation->difficulty,
            $generation->language,
            $existingQuestions
        );

        $replacement = $response['questions'][0];

        DB::transaction(function () use ($draftQuestion, $replacement) {
            $draftQuestion->update([
                'question_text' => $replacement['question'],
                'explanation' => $replacement['explanation'] ?? null,
            ]);

            $draftQuestion->options()->delete();

            $options = [];

            foreach ($replacement['options'] as $index => $option) {
                $options[] = [
                    'option_text' => $option['text'],
                    'is_correct' => $option['is_correct'],
                    'sort_order' => $index + 1,
                ];
            }

            $draftQuestion->options()->createMany($options);
        });

        return response()->json([
            'status' => true,
            'message' => 'Question regenerated successfully.',
            'data' => $draftQuestion->fresh()->load('options'),
        ]);

    } catch (Throwable $exception) {
        Log::error('AI question regeneration failed', [
            'generation_id' => $generation->id,
            'question_id' => $question,
            'error' => $exception->getMessage(),
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Unable to generate a unique replacement question. Your original question has been kept. Please try again.',
        ], 422);
    }
}

public function updateQuestionSelection(
    Request $request,
    AiQuizGeneration $generation,
    int $question
) {
    $teacher = $request->user();

    if (
        $generation->teacher_id != $teacher->id ||
        $generation->institute_id != $teacher->institute_id
    ) {
        return response()->json([
            'status' => false,
            'message' => 'Draft not found.',
        ], 404);
    }

    if ($generation->status !== 'awaiting_review') {
        return response()->json([
            'status' => false,
            'message' => 'This draft cannot be modified.',
        ], 422);
    }

    $validated = $request->validate([
        'is_selected' => 'required|boolean',
    ]);

    $draftQuestion = $generation->draftQuestions()->find($question);

    if (!$draftQuestion) {
        return response()->json([
            'status' => false,
            'message' => 'Question not found.',
        ], 404);
    }

    $draftQuestion->update([
        'is_selected' => $validated['is_selected'],
    ]);

    return response()->json([
        'status' => true,
        'message' => 'Question selection updated.',
        'data' => $draftQuestion,
    ]);
}


public function deleteQuestion(Request $request, AiQuizGeneration $generation, int $question)
{
    $teacher = $request->user();

    if (
        $generation->teacher_id != $teacher->id ||
        $generation->institute_id != $teacher->institute_id
    ) {
        return response()->json([
            'status' => false,
            'message' => 'Draft not found.',
        ], 404);
    }

    if ($generation->status !== 'awaiting_review') {
        return response()->json([
            'status' => false,
            'message' => 'This draft cannot be modified.',
        ], 422);
    }

    $draftQuestion = $generation->draftQuestions()->find($question);

    if (!$draftQuestion) {
        return response()->json([
            'status' => false,
            'message' => 'Question not found.',
        ], 404);
    }

    if ($generation->draftQuestions()->count() <= 1) {
        return response()->json([
            'status' => false,
            'message' => 'At least one question must remain in the draft.',
        ], 422);
    }

    DB::transaction(function () use ($generation, $draftQuestion) {
        $draftQuestion->options()->delete();
        $draftQuestion->delete();

        $remainingQuestions = $generation->draftQuestions()
            ->orderBy('sort_order')
            ->get();

        foreach ($remainingQuestions as $index => $item) {
            $item->update([
                'sort_order' => $index + 1,
            ]);
        }
    });

    return response()->json([
        'status' => true,
        'message' => 'Draft question deleted successfully.',
        'data' => $generation->fresh()->load('draftQuestions.options'),
    ]);
}

public function approve(Request $request, AiQuizGeneration $generation)
{
    $teacher = $request->user();

    if (
        $generation->teacher_id != $teacher->id ||
        $generation->institute_id != $teacher->institute_id
    ) {
        return response()->json([
            'status' => false,
            'message' => 'Draft not found.',
        ], 404);
    }

    $quiz = DB::transaction(function () use ($generation, $teacher) {

        $generation = AiQuizGeneration::where('id', $generation->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($generation->status !== 'awaiting_review') {
            abort(422, 'This draft is not available for approval.');
        }

        if ($generation->generated_quiz_id !== null) {
            abort(422, 'This draft has already been converted into a quiz.');
        }

        $class = SchoolClass::where('id', $generation->class_id)
            ->where('institute_id', $teacher->institute_id)
            ->first();

        $subject = Subject::where('id', $generation->subject_id)
            ->where('institute_id', $teacher->institute_id)
            ->first();

        if (!$class || !$subject) {
            abort(422, 'The selected class or subject is no longer available.');
        }

        $assigned = $teacher->teachingClasses()
            ->wherePivot('class_id', $class->id)
            ->wherePivot('subject_id', $subject->id)
            ->exists();

        if (!$assigned) {
            abort(403, 'You are no longer assigned to this class and subject.');
        }

       $draftQuestions = $generation->draftQuestions()
    ->where('is_selected', true)
    ->with('options')
    ->orderBy('sort_order')
    ->get();

if ($draftQuestions->count() !== $generation->question_count) {
    abort(
        422,
        'Please select exactly ' . $generation->question_count .
        ' questions before approval.'
    );
}
        foreach ($draftQuestions as $draftQuestion) {

            // if ($draftQuestion->marks < 1) {
            //     abort(422, 'Every question must have at least one mark.');
            // }

            if ($draftQuestion->options->count() !== 4) {
                abort(422, 'Every question must have exactly four options.');
            }

            $correctCount = $draftQuestion->options
                ->where('is_correct', true)
                ->count();

            if ($correctCount !== 1) {
                abort(422, 'Every question must have exactly one correct option.');
            }
        }

        // if ($calculatedTotalMarks != $generation->total_marks) {
        //     abort(422, 'The question marks do not match the draft total marks.');
        // }

        // if ($generation->pass_marks > $calculatedTotalMarks) {
        //     abort(422, 'Pass marks cannot exceed total marks.');
        // }
        $baseMarks = intdiv(
    $generation->total_marks,
    $generation->question_count
);

$remainingMarks = $generation->total_marks
    % $generation->question_count;

$calculatedTotalMarks = $generation->total_marks;

if ($generation->pass_marks > $calculatedTotalMarks) {
    abort(422, 'Pass marks cannot exceed total marks.');
}

        $quiz = new Quiz();
        $quiz->institute_id = $generation->institute_id;
        $quiz->class_id = $generation->class_id;
        $quiz->subject_id = $generation->subject_id;
        $quiz->created_by = $teacher->id;
        $quiz->title = $generation->quiz_title;
        $quiz->time_limit_minutes = $generation->time_limit_minutes;
        $quiz->pass_marks = $generation->pass_marks;
        $quiz->total_marks = $calculatedTotalMarks;
        $quiz->is_published = false;
        $quiz->save();

       foreach ($draftQuestions as $index => $draftQuestion) {

            $question = new Question();
            $question->quiz_id = $quiz->id;
            $question->question_text = $draftQuestion->question_text;
            $question->image_url = $draftQuestion->image_url;
            $question->marks_per_question = $baseMarks
    + ($index < $remainingMarks ? 1 : 0);
            $question->save();

            foreach ($draftQuestion->options as $draftOption) {

                $option = new Option();
                $option->question_id = $question->id;
                $option->option_text = $draftOption->option_text;
                $option->image_url = $draftOption->image_url;
                $option->is_correct = $draftOption->is_correct;
                $option->save();
            }
        }

        $generation->update([
            'status' => 'approved',
            'generated_quiz_id' => $quiz->id,
        ]);

        return $quiz;
    });

    return response()->json([
        'status' => true,
        'message' => 'AI quiz approved and saved successfully. The quiz is still unpublished.',
        'data' => $quiz->load('questions.options'),
    ], 201);
}
public function assignments(Request $request)
{
    $teacher = $request->user();

    $assignments = DB::table('class_teacher')
        ->join('classes', 'class_teacher.class_id', '=', 'classes.id')
        ->join('subjects', 'class_teacher.subject_id', '=', 'subjects.id')
        ->where('class_teacher.teacher_id', $teacher->id)
        ->where('classes.institute_id', $teacher->institute_id)
        ->where('subjects.institute_id', $teacher->institute_id)
        ->select(
            'classes.id as class_id',
            'classes.class_name',
            'classes.sort_order',
            'subjects.id as subject_id',
            'subjects.name as subject_name',
        )
        ->distinct()
        ->orderBy('classes.sort_order')
        ->orderBy('subjects.name')
        ->get();

    return response()->json([
        'status' => true,
        'data' => $assignments,
    ]);
}
public function addQuestions(
    Request $request,
    AiQuizGeneration $generation,
    QuizGenerationService $generator,
    QuizValidationService $validator
) {
    set_time_limit(300);
    ini_set('max_execution_time', '300');
    $teacher = $request->user();

    if (
        $generation->teacher_id != $teacher->id ||
        $generation->institute_id != $teacher->institute_id
    ) {
        return response()->json([
            'status' => false,
            'message' => 'Draft not found.',
        ], 404);
    }

    if ($generation->status !== 'awaiting_review') {
        return response()->json([
            'status' => false,
            'message' => 'This draft cannot be modified.',
        ], 422);
    }

    $existingCount = $generation->draftQuestions()->count();
    $missingCount = $generation->question_count - $existingCount;

    if ($missingCount <= 0) {
        return response()->json([
            'status' => false,
            'message' => 'You already have the required number of generated questions.',
        ], 422);
    }

    $validated = $request->validate([
        'question_count' => 'required|integer|min:1|max:' . $missingCount,
    ]);

    $sourceText = $generation->source_text;

    if (empty(trim($sourceText ?? ''))) {
        return response()->json([
            'status' => false,
            'message' => 'The original source material is not available for this draft.',
        ], 422);
    }

    try {
        $count = (int) $validated['question_count'];

        $existingQuestions = $generation->draftQuestions()
            ->pluck('question_text')
            ->all();

        $validatedQuiz = $this->generateUniqueQuestions(
            $generator,
            $validator,
            $sourceText,
            $count,
            $generation->difficulty,
            $generation->language,
            $existingQuestions
        );

        DB::transaction(function () use ($generation, $validatedQuiz) {
            $nextSortOrder = (int) $generation->draftQuestions()->max('sort_order') + 1;

            $baseMarks = intdiv(
                $generation->total_marks,
                $generation->question_count
            );

            foreach ($validatedQuiz['questions'] as $index => $question) {
                $draftQuestion = $generation->draftQuestions()->create([
                    'question_text' => $question['question'],
                    'explanation' => $question['explanation'] ?? null,
                    'marks' => max(1, $baseMarks),
                    'sort_order' => $nextSortOrder + $index,
                    'is_selected' => true,
                ]);

                $options = [];

                foreach ($question['options'] as $optionIndex => $option) {
                    $options[] = [
                        'option_text' => $option['text'],
                        'is_correct' => $option['is_correct'],
                        'sort_order' => $optionIndex + 1,
                    ];
                }

                $draftQuestion->options()->createMany($options);
            }
        });

        $generation->load('draftQuestions.options');

        return response()->json([
            'status' => true,
            'message' => $count . ' additional question(s) generated successfully.',
            'data' => $generation,
        ]);

    } catch (Throwable $exception) {
        Log::error('AI additional question generation failed', [
            'generation_id' => $generation->id,
            'error' => $exception->getMessage(),
        ]);

        return response()->json([
            'status' => false,
            'message' => str_starts_with($exception->getMessage(), 'Unable to generate unique questions')
                ? 'AI could not generate enough new, unique questions. Please try again or use more source material.'
                : 'Unable to generate additional questions. Please try again.',
        ], 422);
    }
}
public function status(Request $request, AiQuizGeneration $generation)
{
    $t = $request->user();
    if ($generation->teacher_id != $t->id || $generation->institute_id != $t->institute_id) {
        return response()->json(['status' => false, 'message' => 'Draft not found.'], 404);
    }

    return response()->json([
        'status' => true,
        'data' => $generation->only([
            'id', 'status', 'progress_message', 'progress_percent', 'error_message',
        ]),
    ]);
}



}
