<?php

namespace App\Http\Controllers;

use App\Models\CampusMeetingPoint;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    private const SECTIONS = ['ringkasan', 'titik-cod', 'produk', 'transaksi', 'pengguna', 'laporan'];

    private const MAX_REPORTS = 200;

    public function index(Request $request): View
    {
        // Hanya data untuk bagian yang dibuka yang dimuat.
        $section = $request->text('bagian');
        $section = in_array($section, self::SECTIONS, true) ? $section : 'ringkasan';

        $search = $request->text('q');
        $roleFilter = $request->text('role');
        $campusFilter = $request->text('campus');
        $pointSearch = $request->text('point_q');
        $productSearch = $request->text('product_q');
        $productStatusFilter = $request->text('product_status');
        $transactionSearch = $request->text('tx_q');
        $transactionStatusFilter = $request->text('tx_status');

        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'inactive_users' => User::where('is_active', false)->count(),
            'total_admins' => User::where('role', 'admin')->count(),
            'total_meeting_points' => CampusMeetingPoint::count(),
            'active_meeting_points' => CampusMeetingPoint::where('is_active', true)->count(),
            'total_products' => Product::count(),
            'available_products' => Product::where('status', 'tersedia')->count(),
            'pending_transactions' => Transaction::where('transaction_status', 'menunggu')->count(),
            'pending_product_reports' => \App\Models\ProductReport::where('status', 'baru')->count(),
            'pending_user_reports' => \App\Models\UserReport::where('status', 'baru')->count(),
            'total_transactions' => Transaction::count(),
        ];

        $meetingPoints = $section === 'titik-cod' ? CampusMeetingPoint::query()
            ->when($campusFilter !== '', fn ($q) => $q->where('campus',$campusFilter))
            ->when($pointSearch !== '', function ($q) use ($pointSearch) {$q->where(function ($sub) use ($pointSearch) {
                    $sub->where('point_name', 'like', "%{$pointSearch}%")
                        ->orWhere('address_description', 'like', "%{$pointSearch}%")
                        ->orWhere('campus', 'like', "%{$pointSearch}%");
                });
            })
            ->orderBy('campus')
            ->orderBy('point_name')
            ->get() : collect();

        $products = $section === 'produk' ? Product::query()
            ->with(['seller', 'category', 'media'])
            ->when($productSearch !== '', function ($q) use ($productSearch) {$q->where(function ($sub) use ($productSearch) {
                    $sub->where('product_name', 'like', "%{$productSearch}%")
                        ->orWhere('description', 'like', "%{$productSearch}%")
                        ->orWhereHas('seller', function ($sellerQ) use ($productSearch) {
                            $sellerQ->where('name', 'like', "%{$productSearch}%")
                                ->orWhere('email', 'like', "%{$productSearch}%");
                        });
                });
            })
            ->when(in_array($productStatusFilter, ['tersedia', 'terjual', 'diarsipkan'], true), fn ($q) => $q->where('status',$productStatusFilter))
            ->orderByDesc('product_id')
            ->paginate(10, ['*'], 'products_page')
            ->withQueryString() : collect();

        $txStatusColumn = match (true) {
            Schema::hasColumn('transactions', 'transaction_status') => 'transaction_status',
            Schema::hasColumn('transactions', 'cod_status') => 'cod_status',
            default => 'status',
        };

        $transactions = in_array($section, ['ringkasan', 'transaksi'], true) ? Transaction::query()
            ->with(['items.product', 'buyer', 'seller', 'meetingPoint'])
            ->when($transactionSearch !== '', function ($q) use ($transactionSearch) {$q->where(function ($sub) use ($transactionSearch) {
                    $sub->whereHas('items.product', fn ($p) => $p->where('product_name', 'like', "%{$transactionSearch}%"))
                        ->orWhereHas('buyer', fn ($b) => $b->where('name', 'like', "%{$transactionSearch}%"))
                        ->orWhereHas('seller', fn ($s) => $s->where('name', 'like', "%{$transactionSearch}%"));
                });
            })
            ->when($transactionStatusFilter !== '', fn ($q) =>$q->where($txStatusColumn,$transactionStatusFilter))
            ->orderByDesc('transaction_id')
            ->paginate(10, ['*'], 'transactions_page')
            ->withQueryString() : collect();

        $users = $section === 'pengguna' ? User::query()
            ->when($search !== '', function ($q) use ($search) {$q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('npm', 'like', "%{$search}%");
                });
            })
            ->when(in_array($roleFilter, ['user', 'admin'], true), fn ($q) => $q->where('role',$roleFilter))
            ->orderByDesc('user_id')
            ->paginate(10, ['*'], 'users_page')
            ->withQueryString() : collect();

        // Laporan barang dikelompokkan per barang, yang terbanyak di atas.
        $reportStatus = $request->query('laporan') === 'selesai' ? 'selesai' : 'baru';
        $reportGroups = $section === 'laporan' ? \App\Models\ProductReport::query()
            ->with(['product.seller', 'product.media' => fn ($q) => $q->where('media_type', 'foto')->orderBy('display_order'), 'reporter'])
            ->where('status', $reportStatus)
            ->latest()
            ->limit(self::MAX_REPORTS)
            ->get()
            ->groupBy('product_id')
            ->sortByDesc(fn ($reports) => $reports->count()) : collect();
        $reportKind = $request->query('jenis') === 'pengguna' ? 'pengguna' : 'barang';
        $userReportGroups = $section === 'laporan' ? \App\Models\UserReport::query()
            ->with(['reported', 'reporter'])
            ->where('status', $reportStatus)
            ->latest()
            ->limit(self::MAX_REPORTS)
            ->get()
            ->groupBy('reported_id')
            ->sortByDesc(fn ($reports) => $reports->count()) : collect();
        // Potongan percakapan terakhir untuk laporan yang dikirim dari chat (bahan peninjauan admin).
        $reportConversations = $section === 'laporan' ? \App\Models\Conversation::query()
            ->whereIn('conversation_id', $userReportGroups->flatten()->pluck('conversation_id')->filter()->unique())
            ->with(['messages' => fn ($q) => $q->latest('message_id')->limit(200), 'buyer:user_id,name', 'seller:user_id,name'])
            ->get()
            ->keyBy('conversation_id') : collect();

        return view('admin.dashboard', [
            'bagian' => $section,
            'stats' => $stats,
            'reportGroups' => $reportGroups,
            'reportStatus' => $reportStatus,
            'reportKind' => $reportKind,
            'userReportGroups' => $userReportGroups,
            'reportConversations' => $reportConversations,
            'meetingPoints' => $meetingPoints,
            'products' => $products,
            'transactions' => $transactions,
            'users' => $users,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'campusFilter' => $campusFilter,
            'pointSearch' => $pointSearch,
            'productSearch' => $productSearch,
            'productStatusFilter' => $productStatusFilter,
            'transactionSearch' => $transactionSearch,
            'transactionStatusFilter' => $transactionStatusFilter,
        ]);
    }

    public function storeMeetingPoint(Request $request): RedirectResponse
    {
        $validated =$request->validate(
            [
                'campus' => ['required', Rule::in(['UNSIKA', 'UBP'])],
                'point_name' => ['required', 'string', 'max:150'],
                'address_description' => ['required', 'string', 'max:500'],
                'is_active' => ['nullable', 'boolean'],
            ],
            [
                'campus.required' => 'Kampus wajib dipilih.',
                'campus.in' => 'Kampus hanya boleh UNSIKA atau UBP.',
                'point_name.required' => 'Nama titik COD wajib diisi.',
                'address_description.required' => 'Deskripsi lokasi wajib diisi.',
            ]
        );

        CampusMeetingPoint::create([
            'campus' => $validated['campus'],
            'point_name' => trim($validated['point_name']),
            'address_description' => trim($validated['address_description']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.dashboard', ['bagian' => 'titik-cod'])
            ->with('success', 'Titik COD kampus berhasil ditambahkan.');
    }

    public function updateMeetingPoint(Request $request, CampusMeetingPoint$meetingPoint): RedirectResponse
    {
        $validated =$request->validate(
            [
                'campus' => ['required', Rule::in(['UNSIKA', 'UBP'])],
                'point_name' => ['required', 'string', 'max:150'],
                'address_description' => ['required', 'string', 'max:500'],
                'is_active' => ['nullable', 'boolean'],
            ],
            [
                'campus.required' => 'Kampus wajib dipilih.',
                'point_name.required' => 'Nama titik COD wajib diisi.',
                'address_description.required' => 'Deskripsi lokasi wajib diisi.',
            ]
        );

        $meetingPoint->update([
            'campus' => $validated['campus'],
            'point_name' => trim($validated['point_name']),
            'address_description' => trim($validated['address_description']),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.dashboard', ['bagian' => 'titik-cod'])
            ->with('success', 'Titik COD kampus berhasil diperbarui.');
    }

    public function destroyMeetingPoint(CampusMeetingPoint $meetingPoint): RedirectResponse
    {
        if ($meetingPoint->transactions()->exists()) {$meetingPoint->update(['is_active' => false]);

            return redirect()
                ->route('admin.dashboard', ['bagian' => 'titik-cod'])
                ->with('success', 'Titik COD sudah pernah dipakai transaksi sehingga dinonaktifkan (tidak dihapus permanen).');
        }

        $meetingPoint->delete();

        return redirect()
            ->route('admin.dashboard', ['bagian' => 'titik-cod'])
            ->with('success', 'Titik COD kampus berhasil dihapus.');
    }

    public function destroyProduct(Product $product, ProductService $productService): RedirectResponse
    {
        $productName = $product->product_name;

        return redirect()
            ->route('admin.dashboard', ['bagian' => 'produk'])
            ->with('success', $productService->delete($product)
                ? "Produk \"{$productName}\" berhasil dihapus dari marketplace."
                : "Produk \"{$productName}\" punya riwayat transaksi, chat, atau laporan, jadi diarsipkan dan disembunyikan dari katalog.");
    }

    public function toggleUserStatus(User $user): RedirectResponse
    {
        if ($user->user_id === Auth::id()) {
            return redirect()
                ->route('admin.dashboard', ['bagian' => 'pengguna'])
                ->with('error', 'Kamu tidak dapat menonaktifkan akunmu sendiri.');
        }

        $user->is_active = ! (bool)$user->is_active;
        $user->save();

        $statusText =$user->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->route('admin.dashboard', ['bagian' => 'pengguna'])
            ->with('success', "Akun {$user->name} berhasil {$statusText}.");
    }

    public function updateUserRole(Request $request, User$user): RedirectResponse
    {
        $validated =$request->validate([
            'role' => ['required', Rule::in(['user', 'admin'])],
        ]);

        if ($user->user_id === Auth::id() &&$validated['role'] !== 'admin') {
            return redirect()
                ->route('admin.dashboard', ['bagian' => 'pengguna'])
                ->with('error', 'Kamu tidak dapat mengubah role akunmu sendiri menjadi user.');
        }

        $user->role = $validated['role'];$user->save();

        return redirect()
            ->route('admin.dashboard', ['bagian' => 'pengguna'])
            ->with('success', "Role {$user->name} berhasil diubah menjadi {$validated['role']}.");
    }
}