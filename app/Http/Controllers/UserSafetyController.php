<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\UserReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Blokir dan laporkan pengguna (dari halaman chat). */
class UserSafetyController extends Controller
{
    public function block(Request $request, User $user): RedirectResponse
    {
        abort_if((int) $user->user_id === (int) $request->user()->user_id, 403);

        UserBlock::firstOrCreate(['blocker_id' => $request->user()->user_id, 'blocked_id' => $user->user_id]);

        return back()->with('success', $user->name.' diblokir. Kalian tidak bisa saling mengirim pesan.');
    }

    public function unblock(Request $request, User $user): RedirectResponse
    {
        UserBlock::where('blocker_id', $request->user()->user_id)->where('blocked_id', $user->user_id)->delete();

        return back()->with('success', 'Blokir untuk '.$user->name.' dibuka.');
    }

    public function report(Request $request, User $user): RedirectResponse
    {
        $reporter = $request->user();
        abort_if((int) $user->user_id === (int) $reporter->user_id, 403);

        $validated = $request->validate(
            [
                'reason' => ['required', Rule::in(array_keys(config('seklov.user_report_reasons')))],
                'note' => ['nullable', 'string', 'max:500', 'required_if:reason,lainnya'],
                'conversation_id' => ['nullable', 'integer'],
            ],
            [
                'reason.required' => 'Pilih alasan laporan.',
                'reason.in' => 'Alasan laporan tidak valid.',
                'note.required_if' => 'Tulis catatan untuk alasan Lainnya.',
                'note.max' => 'Catatan maksimal 500 karakter.',
            ],
        );

        // Simpan tautan percakapan hanya kalau pelapor memang ikut di percakapan itu.
        $conversationId = null;
        if (! empty($validated['conversation_id'])) {
            $conversation = Conversation::find($validated['conversation_id']);
            $isParticipant = $conversation && in_array((int) $reporter->user_id, [(int) $conversation->buyer_id, (int) $conversation->seller_id], true);
            $conversationId = $isParticipant ? $conversation->conversation_id : null;
        }

        $alreadyOpen = UserReport::where('reporter_id', $reporter->user_id)->where('reported_id', $user->user_id)->where('status', 'baru')->exists();
        if (! $alreadyOpen) {
            UserReport::create([
                'reporter_id' => $reporter->user_id,
                'reported_id' => $user->user_id,
                'conversation_id' => $conversationId,
                'reason' => $validated['reason'],
                'note' => $validated['note'] ?? null,
            ]);
        }

        if ($request->boolean('also_block')) {
            UserBlock::firstOrCreate(['blocker_id' => $reporter->user_id, 'blocked_id' => $user->user_id]);
        }

        return back()->with('success', $alreadyOpen
            ? 'Kamu sudah melaporkan '.$user->name.'. Admin sedang meninjaunya.'
            : 'Terima kasih, laporan tentang '.$user->name.' sudah dikirim ke admin.');
    }

    /** Admin: tandai semua laporan baru tentang satu pengguna sebagai selesai. */
    public function resolve(User $user): RedirectResponse
    {
        $count = UserReport::where('reported_id', $user->user_id)->where('status', 'baru')
            ->update(['status' => 'selesai', 'resolved_at' => now()]);

        return redirect()
            ->route('admin.dashboard', ['bagian' => 'laporan', 'jenis' => 'pengguna'])
            ->with('success', "{$count} laporan tentang {$user->name} ditandai selesai.");
    }
}
