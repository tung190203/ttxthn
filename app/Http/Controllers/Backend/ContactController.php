<?php

namespace App\Http\Controllers\Backend;

use App\Exports\ContactsExport;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ProjectIndustries;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

class ContactController extends Controller
{
    public function __construct()
    {
        $this->selectedMainMenu = 'contact';
        parent::__construct();
    }

    public function index(Request $request)
    {
        $this->authorizeAction('contact');

        $filter = [
            'keyword' => $request->get('keyword', ''),
            'industry_id' => $request->get('industry_id', ''),
            'is_processed' => $request->get('is_processed', ''),
            'from_date' => $request->get('from_date', ''),
            'to_date' => $request->get('to_date', ''),
        ];

        $query = Contact::query()
            ->with('projectIndustry')
            ->orderByDesc('created_at');

        if (!empty($filter['keyword'])) {
            $kw = trim($filter['keyword']);
            $query->where(function ($q) use ($kw) {
                $q->where('name', 'like', "%{$kw}%")
                    ->orWhere('email', 'like', "%{$kw}%")
                    ->orWhere('phone', 'like', "%{$kw}%")
                    ->orWhere('message', 'like', "%{$kw}%");
            });
        }

        if (!empty($filter['industry_id'])) {
            $query->where('project_industry_id', $filter['industry_id']);
        }

        if ($filter['is_processed'] !== '' && $filter['is_processed'] !== null) {
            $query->where('is_processed', (bool) $filter['is_processed']);
        }

        if (!empty($filter['from_date'])) {
            $query->whereDate('created_at', '>=', $filter['from_date']);
        }

        if (!empty($filter['to_date'])) {
            $query->whereDate('created_at', '<=', $filter['to_date']);
        }

        $contacts = $query->paginate(20)->appends($request->query());
        $industries = ProjectIndustries::withOther()->orderBy('id', 'asc')->get();

        $stats = [
            'total' => Contact::count(),
            'processed' => Contact::where('is_processed', true)->count(),
            'unprocessed' => Contact::where('is_processed', false)->count(),
        ];

        return view('backend.contact.index', compact('contacts', 'industries', 'filter', 'stats'));
    }

    public function show(Contact $contact)
    {
        $this->authorizeAction('contact');

        $contact->load('projectIndustry');

        return view('backend.contact.show', compact('contact'));
    }

    public function toggleProcessed(Request $request, Contact $contact)
    {
        $this->authorizeAction('contact');

        $isProcessed = $request->has('is_processed')
            ? $request->boolean('is_processed')
            : !$contact->is_processed;

        $contact->is_processed = $isProcessed;
        $contact->processed_at = $isProcessed ? now() : null;
        $contact->save();

        return response()->json([
            'success' => true,
            'is_processed' => (bool) $contact->is_processed,
            'processed_at' => $contact->processed_at ? $contact->processed_at->format('d/m/Y H:i') : null,
            'stats' => [
                'total' => Contact::count(),
                'processed' => Contact::where('is_processed', true)->count(),
                'unprocessed' => Contact::where('is_processed', false)->count(),
            ],
        ]);
    }

    public function bulkToggleProcessed(Request $request)
    {
        $this->authorizeAction('contact');

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:contacts,id',
            'is_processed' => 'required|boolean',
        ]);

        $isProcessed = (bool) $validated['is_processed'];
        $processedAt = $isProcessed ? now() : null;

        Contact::whereIn('id', $validated['ids'])->update([
            'is_processed' => $isProcessed,
            'processed_at' => $processedAt,
        ]);

        return response()->json([
            'success' => true,
            'is_processed' => $isProcessed,
            'processed_at' => $processedAt ? $processedAt->format('d/m/Y H:i') : null,
            'stats' => [
                'total' => Contact::count(),
                'processed' => Contact::where('is_processed', true)->count(),
                'unprocessed' => Contact::where('is_processed', false)->count(),
            ],
        ]);
    }

    public function export(Request $request)
    {
        $this->authorizeAction('contact');

        $filter = [
            'keyword' => $request->get('keyword', ''),
            'industry_id' => $request->get('industry_id', ''),
            'is_processed' => $request->get('is_processed', ''),
            'from_date' => $request->get('from_date', ''),
            'to_date' => $request->get('to_date', ''),
        ];

        $fileName = 'Thong_ke_lien_he_Ban_do_Dau_tu_Ha_Noi_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(new ContactsExport($filter), $fileName);
    }

    public function delete($id)
    {
        $this->authorizeAction('contact/delete');

        $contact = Contact::findOrFail($id);
        $contact->delete();

        return redirect()->route('backend_contact')->with('success', 'Đã xóa liên hệ thành công.');
    }

    private function authorizeAction(string $permission): void
    {
        if (Gate::denies($permission)) {
            abort(403, 'Bạn không có quyền truy cập chức năng này.');
        }
    }
}
