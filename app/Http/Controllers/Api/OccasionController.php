<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Occasion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// The customer's occasions calendar (only their own rows).
class OccasionController extends Controller
{
    public function index(Request $request)
    {
        $list = $request->user()->occasions()->get()
            ->sortBy(fn (Occasion $o) => $o->daysLeft())->values();

        return response()->json(['data' => $list->map(fn ($o) => $this->present($o))]);
    }

    public function store(Request $request)
    {
        if ($request->user()->occasions()->count() >= 50) {
            return response()->json(['message' => __('You can save up to 50 dates.')], 422);
        }

        $occasion = $request->user()->occasions()->create($this->validated($request));

        return response()->json(['data' => $this->present($occasion), 'message' => __('Saved. We will remind you a week before.')], 201);
    }

    public function update(Request $request, Occasion $occasion)
    {
        $this->own($request, $occasion);
        $data = $this->validated($request);

        // Date changed: allow a reminder again this year.
        if ($data['month'] != $occasion->month || $data['day'] != $occasion->day) {
            $data['last_reminded_on'] = null;
        }
        $occasion->update($data);

        return response()->json(['data' => $this->present($occasion), 'message' => __('Saved.')]);
    }

    public function destroy(Request $request, Occasion $occasion)
    {
        $this->own($request, $occasion);
        $occasion->delete();

        return response()->json(['message' => __('Deleted.')]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'person_name' => 'required|string|max:80',
            'relation' => 'nullable|string|max:40',
            'type' => ['required', Rule::in(Occasion::TYPES)],
            'month' => 'required|integer|between:1,12',
            'day' => 'required|integer|between:1,31',
            'note' => 'nullable|string|max:200',
            'remind_days' => 'nullable|integer|in:1,3,7,14',
        ]);

        // 31 April does not exist (29 Feb is allowed: it falls on 28 Feb in short years).
        if (! checkdate($data['month'], $data['day'], 2024)) {
            abort(response()->json(['message' => __('This date does not exist.'), 'errors' => ['day' => [__('This date does not exist.')]]], 422));
        }
        $data['remind_days'] = $data['remind_days'] ?? 7;
        $data['person_name'] = strip_tags($data['person_name']);

        return $data;
    }

    private function own(Request $request, Occasion $occasion): void
    {
        abort_unless($occasion->user_id === $request->user()->id, 404);
    }

    private function present(Occasion $o): array
    {
        return [
            'id' => $o->id,
            'person_name' => $o->person_name,
            'relation' => $o->relation,
            // common words (sister, mum, best friend…) shown in the visitor's language; anything else as they wrote it
            'relation_label' => $this->relationLabel($o->relation),
            'type' => $o->type,
            'type_label' => __('occasion_type.' . $o->type),
            'month' => $o->month,
            'day' => $o->day,
            'note' => $o->note,
            'remind_days' => $o->remind_days,
            'next_date' => $o->nextDate()->toDateString(),
            'next_label' => $o->nextDate()->translatedFormat('l j F'),
            'days_left' => $o->daysLeft(),
        ];
    }

    private function relationLabel(?string $relation): ?string
    {
        if (! $relation) {
            return null;
        }
        $key = 'relation.' . mb_strtolower(trim($relation));
        $label = __($key);

        return $label === $key ? $relation : $label;
    }
}
