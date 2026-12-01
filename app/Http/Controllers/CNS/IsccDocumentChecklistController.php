<?php

namespace App\Http\Controllers\CNS;

use App\CnsIsccDocumentChecklist;
use App\CnsIsccDocumentChecklistFile;
use App\Http\Controllers\Controller;
use App\Support\DhtmlxGridPagination;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class IsccDocumentChecklistController extends Controller
{
    public function index()
    {
        return view('cns.iscc-document-checklist.index');
    }

    public function indexXml(Request $request)
    {
        $location = auth()->user()->Location ?? null;

        $query = CnsIsccDocumentChecklist::query()
            ->withCount(['files as filled_items_count' => function ($q) {
                $q->select(DB::raw('COUNT(DISTINCT item_code)'));
            }])
            ->when($location, function ($q, $loc) {
                $q->where('location', $loc);
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->status);
            })
            ->when($request->filled('jenis_audit'), function ($q) use ($request) {
                $q->where('jenis_audit', $request->jenis_audit);
            })
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . trim($request->q) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('certificate_no', 'like', $term)
                        ->orWhere('entity_name', 'like', $term);
                });
            });

        if (!$request->filled('sort_col')) {
            $query->orderByDesc('id');
        }

        $paginated = DhtmlxGridPagination::paginateQuery($query, $request, [
            'sort_map' => [
                1 => 'certificate_no',
                2 => 'entity_name',
                3 => 'jenis_audit',
                4 => 'valid_start',
                6 => 'status',
            ],
        ]);

        $totalItems = count(CnsIsccDocumentChecklist::ITEMS);
        $nomor = $paginated['posStart'] + 1;
        $bodyXml = '';

        foreach ($paginated['rows'] as $row) {
            $validRange = ($row->valid_start ? $row->valid_start->format('d M Y') : '-')
                . ' - '
                . ($row->valid_end ? $row->valid_end->format('d M Y') : '-');
            $progress = $row->filled_items_count . ' / ' . $totalItems . ' item';
            $status = $row->status ?: CnsIsccDocumentChecklist::STATUS_DRAFT;
            $jenisAudit = $row->jenis_audit ?: CnsIsccDocumentChecklist::JENIS_AUDIT_EXTERNAL;

            $bodyXml .= '<row id="' . e($row->id) . '">';
            $bodyXml .= '<cell>' . $nomor++ . '</cell>';
            $bodyXml .= '<cell>' . e($row->certificate_no) . '</cell>';
            $bodyXml .= '<cell>' . e($row->entity_name) . '</cell>';
            $bodyXml .= '<cell>' . e($jenisAudit) . '</cell>';
            $bodyXml .= '<cell>' . e($validRange) . '</cell>';
            $bodyXml .= '<cell>' . e($progress) . '</cell>';
            $bodyXml .= '<cell>' . e($status) . '</cell>';
            $bodyXml .= '</row>';
        }

        return DhtmlxGridPagination::response($paginated['total'], $paginated['posStart'], $bodyXml);
    }

    public function create()
    {
        return view('cns.iscc-document-checklist.create', [
            'companies'         => $this->companyOptions(),
            'jenisAuditOptions' => CnsIsccDocumentChecklist::JENIS_AUDIT_OPTIONS,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'certificate_no' => 'required|string|max:100',
            'supplier_id'    => [
                'required',
                'integer',
                Rule::exists('supplier', 'ID')->where(function ($q) {
                    $q->where('Is_Company', 1);
                }),
            ],
            'jenis_audit'    => ['required', Rule::in(CnsIsccDocumentChecklist::JENIS_AUDIT_OPTIONS)],
            'valid_start'    => 'required|date',
            'valid_end'      => 'required|date|after_or_equal:valid_start',
        ]);

        $supplier = DB::table('supplier')
            ->where('ID', $validated['supplier_id'])
            ->where('Is_Company', 1)
            ->first();

        $user = auth()->user();
        $checklist = CnsIsccDocumentChecklist::create([
            'certificate_no' => trim($validated['certificate_no']),
            'supplier_id'    => $supplier->ID,
            'entity_name'    => $supplier->Company_Name,
            'jenis_audit'    => $validated['jenis_audit'],
            'valid_start'    => $validated['valid_start'],
            'valid_end'      => $validated['valid_end'],
            'status'         => CnsIsccDocumentChecklist::STATUS_DRAFT,
            'item_notes'     => [],
            'location'       => $user->Location ?? null,
            'created_by'     => $user->username ?? $user->name ?? null,
            'updated_by'     => $user->username ?? $user->name ?? null,
        ]);

        return redirect()
            ->route('cns-iscc-document-checklist.show', $checklist->id)
            ->with('success', 'Document checklist dibuat. Silakan unggah dokumen.');
    }

    public function show($id)
    {
        $checklist = $this->findAuthorizedChecklist($id);
        $filesByItem = $checklist->files()->orderBy('id')->get()->groupBy('item_code');

        return view('cns.iscc-document-checklist.show', [
            'checklist'         => $checklist,
            'items'             => CnsIsccDocumentChecklist::ITEMS,
            'filesByItem'       => $filesByItem,
            'companies'         => $this->companyOptions(),
            'jenisAuditOptions' => CnsIsccDocumentChecklist::JENIS_AUDIT_OPTIONS,
            'filledCount'       => $filesByItem->keys()->count(),
            'totalItems'        => count(CnsIsccDocumentChecklist::ITEMS),
        ]);
    }

    public function update(Request $request, $id)
    {
        $checklist = $this->findAuthorizedChecklist($id);
        if ($checklist->isFinal()) {
            return redirect()
                ->route('cns-iscc-document-checklist.show', $checklist->id)
                ->with('error', 'Checklist sudah berstatus FINAL dan terkunci.');
        }

        $validated = $request->validate([
            'certificate_no' => 'required|string|max:100',
            'supplier_id'    => [
                'required',
                'integer',
                Rule::exists('supplier', 'ID')->where(function ($q) {
                    $q->where('Is_Company', 1);
                }),
            ],
            'jenis_audit'    => ['required', Rule::in(CnsIsccDocumentChecklist::JENIS_AUDIT_OPTIONS)],
            'valid_start'    => 'required|date',
            'valid_end'      => 'required|date|after_or_equal:valid_start',
            'notes'          => 'nullable|array',
            'notes.*'        => 'nullable|string|max:1000',
        ]);

        $supplier = DB::table('supplier')
            ->where('ID', $validated['supplier_id'])
            ->where('Is_Company', 1)
            ->first();

        $allowedCodes = array_flip(CnsIsccDocumentChecklist::itemCodes());
        $cleanNotes = [];
        foreach (($validated['notes'] ?? []) as $code => $note) {
            if (isset($allowedCodes[$code]) && trim((string) $note) !== '') {
                $cleanNotes[$code] = trim((string) $note);
            }
        }

        $user = auth()->user();
        $checklist->update([
            'certificate_no' => trim($validated['certificate_no']),
            'supplier_id'    => $supplier->ID,
            'entity_name'    => $supplier->Company_Name,
            'jenis_audit'    => $validated['jenis_audit'],
            'valid_start'    => $validated['valid_start'],
            'valid_end'      => $validated['valid_end'],
            'item_notes'     => $cleanNotes,
            'updated_by'     => $user->username ?? $user->name ?? null,
        ]);

        return redirect()
            ->route('cns-iscc-document-checklist.show', $checklist->id)
            ->with('success', 'Perubahan draft berhasil disimpan.');
    }

    public function uploadFiles(Request $request, $id)
    {
        $checklist = $this->findAuthorizedChecklist($id);
        if ($checklist->isFinal()) {
            return redirect()
                ->route('cns-iscc-document-checklist.show', $checklist->id)
                ->with('error', 'Checklist sudah FINAL. Upload tidak diizinkan.');
        }

        $validated = $request->validate([
            'files'     => 'required|array|min:1',
            'files.*'   => 'array',
            'files.*.*' => 'file|mimes:pdf,jpg,jpeg,png,xls,xlsx,doc,docx|max:10240',
        ]);

        $allowedCodes = array_flip(CnsIsccDocumentChecklist::itemCodes());
        $user = auth()->user();
        $uploader = $user->username ?? $user->name ?? null;
        $uploadedCount = 0;

        foreach ($request->file('files', []) as $itemCode => $itemFiles) {
            if (!isset($allowedCodes[$itemCode]) || !is_array($itemFiles)) {
                continue;
            }
            $dir = "cns/iscc-document-checklist/{$checklist->id}/{$itemCode}";
            foreach ($itemFiles as $file) {
                if (!$file) {
                    continue;
                }
                $path = Storage::disk('local')->putFile($dir, $file);
                CnsIsccDocumentChecklistFile::create([
                    'checklist_id'  => $checklist->id,
                    'item_code'     => $itemCode,
                    'file_path'     => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type'     => $file->getClientMimeType(),
                    'file_size'     => $file->getSize(),
                    'uploaded_by'   => $uploader,
                ]);
                $uploadedCount++;
            }
        }

        if ($uploadedCount === 0) {
            return redirect()
                ->route('cns-iscc-document-checklist.show', $checklist->id)
                ->with('error', 'Pilih minimal 1 file sebelum menekan tombol Upload.');
        }

        $checklist->update(['updated_by' => $uploader]);

        return redirect()
            ->route('cns-iscc-document-checklist.show', $checklist->id)
            ->with('success', $uploadedCount . ' file berhasil diunggah.');
    }

    public function viewFile($fileId)
    {
        $file = $this->findAuthorizedFile($fileId);
        if (!Storage::disk('local')->exists($file->file_path)) {
            abort(404, 'File tidak ditemukan di penyimpanan.');
        }

        $fullPath = Storage::disk('local')->path($file->file_path);

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . addslashes($file->original_name) . '"',
        ]);
    }

    public function downloadFile($fileId)
    {
        $file = $this->findAuthorizedFile($fileId);
        if (!Storage::disk('local')->exists($file->file_path)) {
            abort(404, 'File tidak ditemukan di penyimpanan.');
        }

        return Storage::disk('local')->download($file->file_path, $file->original_name);
    }

    public function deleteFile($fileId)
    {
        $file = $this->findAuthorizedFile($fileId);
        $checklist = $file->checklist;

        if ($checklist->isFinal()) {
            return redirect()
                ->route('cns-iscc-document-checklist.show', $checklist->id)
                ->with('error', 'Checklist sudah FINAL. File tidak dapat dihapus.');
        }

        if (Storage::disk('local')->exists($file->file_path)) {
            Storage::disk('local')->delete($file->file_path);
        }

        $file->delete();

        return redirect()
            ->route('cns-iscc-document-checklist.show', $checklist->id)
            ->with('success', 'File berhasil dihapus.');
    }

    public function submitFinal($id)
    {
        $checklist = $this->findAuthorizedChecklist($id);
        if ($checklist->isFinal()) {
            return redirect()
                ->route('cns-iscc-document-checklist.show', $checklist->id)
                ->with('error', 'Checklist sudah berstatus FINAL.');
        }

        $uploadedCodes = $checklist->files()->distinct()->pluck('item_code')->all();
        $missing = $checklist->missingItemCodes($uploadedCodes);

        if (!empty($missing)) {
            return redirect()
                ->route('cns-iscc-document-checklist.show', $checklist->id)
                ->with('error', 'Seluruh 25 item wajib memiliki minimal 1 file sebelum Final. Item belum lengkap: ' . implode(', ', $missing));
        }

        $user = auth()->user();
        $actor = $user->username ?? $user->name ?? null;

        $checklist->update([
            'status'       => CnsIsccDocumentChecklist::STATUS_FINAL,
            'submitted_by' => $actor,
            'submitted_at' => Carbon::now(),
            'updated_by'   => $actor,
        ]);

        return redirect()
            ->route('cns-iscc-document-checklist.show', $checklist->id)
            ->with('success', 'Checklist berhasil di-submit sebagai FINAL dan sekarang terkunci.');
    }

    private function companyOptions()
    {
        $location = auth()->user()->Location ?? null;

        return DB::table('supplier')
            ->select('ID', 'Supplier_ID', 'Company_Name')
            ->where('Is_Company', 1)
            ->when($location, function ($q, $loc) {
                $q->where('Location', $loc);
            })
            ->orderBy('Company_Name', 'ASC')
            ->get();
    }

    private function findAuthorizedChecklist($id): CnsIsccDocumentChecklist
    {
        $location = auth()->user()->Location ?? null;

        return CnsIsccDocumentChecklist::query()
            ->when($location, function ($q, $loc) {
                $q->where('location', $loc);
            })
            ->findOrFail($id);
    }

    private function findAuthorizedFile($fileId): CnsIsccDocumentChecklistFile
    {
        $file = CnsIsccDocumentChecklistFile::with('checklist')->findOrFail($fileId);
        $location = auth()->user()->Location ?? null;

        if ($location && $file->checklist && $file->checklist->location !== $location) {
            abort(403);
        }

        return $file;
    }
}
