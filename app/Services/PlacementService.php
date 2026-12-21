<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\RepositoryFactory;

final class PlacementService
{
    public function questions(): array
    {
        return [
            [
                'id' => 'pt-1',
                'cefr' => 'A1',
                'points' => 12,
                'prompt' => 'Chọn câu chào và giới thiệu tự nhiên nhất khi gặp đồng nghiệp mới:',
                'options' => [
                    'Hi, I am Minh. Nice to meet you!',
                    'Hi, I is Minh. Nice meet you!',
                    'Hello, my name are Minh.',
                    'Nice to meeting you, Minh am I.',
                ],
                'correct_index' => 0,
                'explanation' => 'Động từ to-be đi với "I" là "am", cấu trúc chào chuẩn: "Nice to meet you".',
            ],
            [
                'id' => 'pt-2',
                'cefr' => 'A1',
                'points' => 14,
                'prompt' => 'Điền từ đúng: "She ___ to work by bus every morning."',
                'options' => ['go', 'goes', 'going', 'is go'],
                'correct_index' => 1,
                'explanation' => 'Thì Hiện tại đơn với chủ ngữ ngôi thứ 3 số ít ("She") thêm -es -> "goes".',
            ],
            [
                'id' => 'pt-3',
                'cefr' => 'A2',
                'points' => 16,
                'prompt' => 'Chọn câu hỏi lịch sự để hỏi đường đến nhà ga:',
                'options' => [
                    'Where station is?',
                    'Could you tell me how to get to the train station?',
                    'You tell me train station now.',
                    'How can I arriving the station?',
                ],
                'correct_index' => 1,
                'explanation' => 'Cấu trúc "Could you tell me how to get to..." là cách hỏi đường lịch sự chuẩn A2.',
            ],
            [
                'id' => 'pt-4',
                'cefr' => 'A2',
                'points' => 16,
                'prompt' => 'Hoàn thành câu quá khứ: "We ___ a delicious local dish in Da Nang last summer."',
                'options' => ['eat', 'eaten', 'ate', 'eating'],
                'correct_index' => 2,
                'explanation' => '"last summer" là dấu hiệu thì Quá khứ đơn -> quá khứ của "eat" là "ate".',
            ],
            [
                'id' => 'pt-5',
                'cefr' => 'B1',
                'points' => 18,
                'prompt' => 'Chọn đáp án đúng: "I have lived in Ho Chi Minh City ___ five years."',
                'options' => ['since', 'for', 'during', 'from'],
                'correct_index' => 1,
                'explanation' => 'Dùng "for + khoảng thời gian" (five years) trong thì Hiện tại hoàn thành; "since" đi với mốc thời gian.',
            ],
            [
                'id' => 'pt-6',
                'cefr' => 'B1',
                'points' => 18,
                'prompt' => 'Chọn cụm từ phù hợp trong email công việc: "Please let me know if we need to ___ the meeting to Friday."',
                'options' => ['reschedule', 'remember', 'repair', 'replace'],
                'correct_index' => 0,
                'explanation' => '"reschedule a meeting" nghĩa là dời lịch cuộc họp sang thời điểm khác.',
            ],
            [
                'id' => 'pt-7',
                'cefr' => 'B2',
                'points' => 20,
                'prompt' => 'Chọn câu điều kiện chuẩn ngữ pháp: "If I had known about the traffic jam, I ___ earlier."',
                'options' => ['will leave', 'would leave', 'would have left', 'left'],
                'correct_index' => 2,
                'explanation' => 'Câu điều kiện loại 3 diễn tả giả thiết trái với quá khứ: If + Past Perfect, S + would have + V3.',
            ],
            [
                'id' => 'pt-8',
                'cefr' => 'B2',
                'points' => 20,
                'prompt' => 'Chọn liên từ đúng: "___ the tight deadline, the design team delivered an outstanding prototype."',
                'options' => ['Although', 'Despite', 'However', 'Because of'],
                'correct_index' => 1,
                'explanation' => '"Despite" đi với cụm danh từ ("the tight deadline") để chỉ sự tương phản; "Although" cần mệnh đề S+V.',
            ],
        ];
    }

    public function evaluate(string $userId, array $submittedAnswers): array
    {
        $questions = $this->questions();
        $correct = 0;
        $rawPoints = 0;
        $maxPoints = 0;
        $details = [];

        foreach ($questions as $q) {
            $maxPoints += $q['points'];
            $ans = isset($submittedAnswers[$q['id']]) ? (int) $submittedAnswers[$q['id']] : -1;
            $isCorrect = $ans === (int) $q['correct_index'];
            if ($isCorrect) {
                $correct++;
                $rawPoints += $q['points'];
            }
            $details[] = [
                'id' => $q['id'],
                'cefr' => $q['cefr'],
                'prompt' => $q['prompt'],
                'selected' => $ans,
                'correct_index' => $q['correct_index'],
                'correct_text' => $q['options'][$q['correct_index']],
                'is_correct' => $isCorrect,
                'explanation' => $q['explanation'],
            ];
        }

        // Quy đổi điểm (0-125 cho A1-B2 từ bài kiểm tra đầu vào)
        $ratio = $maxPoints > 0 ? ($rawPoints / $maxPoints) : 0;
        $cefrScore = (int) max(10, min(122, round($ratio * 120)));
        $band = cefr_from_score($cefrScore);
        $assignedLevel = $band['level'];

        // Cập nhật hồ sơ người dùng & mở khóa Unit tương ứng trình độ
        $levelOrder = ['A1' => 1, 'A2' => 2, 'B1' => 3, 'B2' => 4, 'C1' => 5, 'C2' => 6];
        $targetRank = $levelOrder[$assignedLevel] ?? 1;

        $currRepo = RepositoryFactory::curriculum();
        $learnRepo = RepositoryFactory::learning();
        $unlockedUnitTitles = [];

        foreach ($currRepo->allUnits() as $unit) {
            $unitRank = $levelOrder[$unit['cefr_level'] ?? 'A1'] ?? 1;
            if ($unitRank <= $targetRank) {
                $unlockedUnitTitles[] = $unit['title'];
                foreach ($currRepo->lessonsByUnit($unit['id']) as $lesson) {
                    $status = $unitRank < $targetRank ? 'completed' : 'unlocked';
                    $learnRepo->upsertLessonProgress($userId, $lesson['id'], [
                        'status' => $status,
                        'best_accuracy' => $unitRank < $targetRank ? 90 : 0,
                    ]);
                }
            }
        }

        RepositoryFactory::users()->update($userId, [
            'cefr_level' => $assignedLevel,
            'cefr_score' => $cefrScore,
            'placement_completed' => true,
        ]);

        return [
            'correct' => $correct,
            'total' => count($questions),
            'cefr_score' => $cefrScore,
            'cefr_level' => $assignedLevel,
            'cefr_label' => $band['label'],
            'unlocked_units' => $unlockedUnitTitles,
            'details' => $details,
        ];
    }
}
