<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\WishlistRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChatController extends Controller
{
    private const MESSAGES_PER_PAGE = 50;

    private const MAX_MESSAGES = 1000;

    public function index(Request $request): View
    {
        return $this->render($request, null);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        Gate::authorize('view', $conversation);

        return $this->render($request, $conversation);
    }

    public function start(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('start', [Conversation::class, $product]);

        if (UserBlock::existsBetween((int) $request->user()->user_id, (int) $product->seller_id)) {
            return back()->with('error', 'Kamu tidak bisa mengirim pesan ke penjual ini.');
        }

        $conversation = Conversation::findOrStart([
            'product_id' => $product->product_id,
            'buyer_id' => $request->user()->user_id,
            'seller_id' => $product->seller_id,
        ]);

        return redirect()->route('chat.show', $conversation);
    }

    public function startWishlist(Request $request, WishlistRequest $wishlist): RedirectResponse
    {
        abort_if((int) $wishlist->user_id === (int) $request->user()->user_id, 403);
        abort_unless($wishlist->status === 'aktif' && $wishlist->expired_at?->isFuture() && $wishlist->user?->is_active, 404);

        if (UserBlock::existsBetween((int) $request->user()->user_id, (int) $wishlist->user_id)) {
            return back()->with('error', 'Kamu tidak bisa mengirim pesan ke pengguna ini.');
        }

        $conversation = Conversation::findOrStart([
            'product_id' => null,
            'wishlist_request_id' => $wishlist->request_id,
            'buyer_id' => $wishlist->user_id,
            'seller_id' => $request->user()->user_id,
        ]);

        return redirect()->route('chat.show', $conversation);
    }

    public function startDirect(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('startDirect', [Conversation::class, $user]);

        if (UserBlock::existsBetween((int) $request->user()->user_id, (int) $user->user_id)) {
            return back()->with('error', 'Kamu tidak bisa mengirim pesan ke pengguna ini.');
        }

        return redirect()->route('chat.show', Conversation::findOrStartDirect($request->user(), $user));
    }

    /** Angka di ikon chat dan lonceng. Percakapan yang sedang terbuka di layar tidak ikut dihitung. */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'unread_count' => Message::query()
                ->unreadFor($request->user())
                ->where('conversation_id', '!=', (int) $request->text('terbuka'))
                ->count(),
            'notification_count' => $request->user()->notifications()->unread()->count(),
        ]);
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        $messages = $conversation->messages()
            ->where('message_id', '>', (int) $request->query('after', 0))
            ->orderBy('message_id')
            ->limit(100)
            ->get(['message_id', 'sender_id', 'message_text', 'sent_at', 'read_at']);

        // Halaman chat sedang terbuka di layar, jadi pesan lawan bicara yang diambil langsung tercatat dibaca.
        $incoming = $messages->whereNull('read_at')->where('sender_id', '!=', $request->user()->user_id);
        if ($incoming->isNotEmpty()) {
            Message::query()->whereKey($incoming->modelKeys())->update(['read_at' => now()]);
        }

        $latestOffer = $conversation->negotiations()
            ->orderByDesc('created_at')
            ->orderByDesc('negotiation_id')
            ->first(['negotiation_id', 'status']);

        return response()->json([
            'messages' => $messages,
            'latest_offer_state' => $latestOffer
                ? $latestOffer->negotiation_id.':'.$latestOffer->status
                : '',
        ]);
    }

    public function store(StoreMessageRequest $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        if (UserBlock::existsBetween((int) $conversation->buyer_id, (int) $conversation->seller_id)) {
            return response()->json(['message' => 'Percakapan ini diblokir. Pesan tidak bisa dikirim.'], 403);
        }

        $message = $conversation->messages()->create([
            'sender_id' => $request->user()->user_id,
            'message_text' => $request->validated('message_text'),
        ]);
        $conversation->touch();

        return response()->json(['message' => $message->fresh()], 201);
    }

    private function render(Request $request, ?Conversation $active): View
    {
        $user = $request->user();
        $userId = $user->user_id;
        $filter = in_array($request->query('filter'), ['penjual', 'pembeli', 'belum'], true)
            ? $request->query('filter')
            : 'semua';
        $search = $request->text('q');

        if ($active) {
            $active->messages()
                ->whereNull('read_at')
                ->where('sender_id', '!=', $userId)
                ->update(['read_at' => now()]);
        }

        $unreadForUser = fn ($query) => $query->whereNull('read_at')->where('sender_id', '!=', $userId);

        $conversations = Conversation::query()
            ->where(fn ($query) => $query->where('buyer_id', $userId)->orWhere('seller_id', $userId))
            ->when($filter === 'penjual', fn ($query) => $query->where('seller_id', $userId))
            ->when($filter === 'pembeli', fn ($query) => $query->where('buyer_id', $userId))
            ->when($filter === 'belum', fn ($query) => $query->whereHas('messages', $unreadForUser))
            ->when($search !== '', function ($query) use ($search, $userId) {
                $like = '%'.$search.'%';

                $query->where(function ($inner) use ($like, $userId) {
                    $inner->whereHas('product', fn ($product) => $product->where('product_name', 'like', $like))
                        ->orWhereHas('wishlistRequest', fn ($wishlist) => $wishlist->where('item_name', 'like', $like))
                        ->orWhereHas('buyer', fn ($person) => $person->where('user_id', '!=', $userId)->where('name', 'like', $like))
                        ->orWhereHas('seller', fn ($person) => $person->where('user_id', '!=', $userId)->where('name', 'like', $like));
                });
            })
            ->with([
                'buyer:user_id,name,campus,profile_photo',
                'seller:user_id,name,campus,profile_photo',
                'wishlistRequest',
                'product' => fn ($product) => $product->with([
                    'media' => fn ($media) => $media->where('media_type', 'foto')->orderBy('display_order'),
                ]),
                'latestMessage',
            ])
            ->withCount(['messages as unread_count' => $unreadForUser])
            ->orderByDesc('updated_at')
            ->orderByDesc('conversation_id')
            ->get();

        $timeline = collect();
        $hasOlderMessages = false;
        $messageLimit = min(self::MAX_MESSAGES, max(self::MESSAGES_PER_PAGE, (int) $request->text('pesan')));

        if ($active) {
            $active->load([
                'buyer:user_id,name,campus,profile_photo',
                'seller:user_id,name,campus,profile_photo',
                'wishlistRequest',
                'product' => fn ($product) => $product->with([
                    'media' => fn ($media) => $media->where('media_type', 'foto')->orderBy('display_order'),
                ]),
                // Diambil satu lebih banyak untuk tahu masih ada pesan yang lebih lama atau tidak.
                'messages' => fn ($messages) => $messages->orderByDesc('message_id')->limit($messageLimit + 1),
                'negotiations' => fn ($offers) => $offers
                    ->with([
                        'product' => fn ($product) => $product->with([
                            'media' => fn ($media) => $media
                                ->where('media_type', 'foto')
                                ->orderBy('display_order'),
                        ]),
                    ])
                    ->orderBy('created_at')
                    ->orderBy('negotiation_id'),
            ]);

            $hasOlderMessages = $active->messages->count() > $messageLimit;
            $active->setRelation('messages', $active->messages->take($messageLimit)->reverse()->values());

            // Tawaran lama ikut disembunyikan bersama pesan sezamannya, kecuali yang masih menunggu jawaban.
            $oldestShown = $hasOlderMessages ? $active->messages->first()->sent_at : null;
            $offers = $active->negotiations->filter(fn ($offer) => $oldestShown === null
                || $offer->status === 'menunggu'
                || $offer->created_at >= $oldestShown);

            // Jawaban penjual tampil sebagai pesan otomatis pada waktu tawaran itu dijawab.
            $responses = $active->wishlist_request_id !== null ? collect() : $active->negotiations
                ->filter(fn ($offer) => $offer->responded_at !== null
                    && in_array($offer->status, ['diterima', 'ditolak'], true)
                    && ($oldestShown === null || $offer->responded_at >= $oldestShown));

            $timeline = $active->messages
                ->map(fn ($message) => ['type' => 'message', 'at' => $message->sent_at, 'item' => $message])
                ->concat($offers->map(fn ($offer) => ['type' => 'offer', 'at' => $offer->created_at, 'item' => $offer]))
                ->concat($responses->map(fn ($offer) => ['type' => 'offer_response', 'at' => $offer->responded_at, 'item' => $offer]))
                ->sortBy(fn ($entry) => $entry['at']?->getTimestamp() ?? 0)
                ->values();
        }

        $blockState = null;
        if ($active) {
            $otherId = (int) $active->buyer_id === (int) $userId ? (int) $active->seller_id : (int) $active->buyer_id;
            $iBlocked = UserBlock::where('blocker_id', $userId)->where('blocked_id', $otherId)->exists();
            $blockState = $iBlocked ? 'saya' : (UserBlock::existsBetween($userId, $otherId) ? 'mereka' : null);
        }

        return view('chat.index', [
            'blockState' => $blockState,
            'conversations' => $conversations,
            'active' => $active,
            'timeline' => $timeline,
            'olderMessagesUrl' => $hasOlderMessages && $messageLimit < self::MAX_MESSAGES
                ? route('chat.show', ['conversation' => $active, 'pesan' => $messageLimit + self::MESSAGES_PER_PAGE])
                    .'#pesan-'.$active->messages->first()->message_id
                : null,
            'filter' => $filter,
            'search' => $search,
        ]);
    }
}
