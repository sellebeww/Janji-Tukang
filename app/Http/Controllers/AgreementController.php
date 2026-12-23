<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\ReminderLog;
use App\Models\Termin;
use App\Notifiers\ConfirmationNotifier;
use App\Services\AgreementFlow;
use App\Services\ConfirmationLink;
use App\Services\TerminFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgreementController extends Controller
{
    public function index(Request $request): View
    {
        return view('agreements.index', [
            'agreements' => $request->user()->hasMany(Agreement::class)->latest()->get(),
            'disputed' => Termin::where('round', '>', 1)->where('status', '!=', 'selesai')
                ->whereHas('agreement', fn ($q) => $q->where('user_id', $request->user()->id))
                ->with('agreement')->get(),
            'reminders' => ReminderLog::whereNull('sent_at')
                // jelang yang sudah lewat digantikan pengingat "lewat"
                ->where(fn ($q) => $q->where('kind', 'lewat')->orWhereHas('termin', fn ($q) => $q->whereDate('due_date', '>=', today())))
                ->whereHas('termin', fn ($q) => $q->where('status', '!=', 'selesai')
                    ->whereHas('agreement', fn ($q) => $q->where('user_id', $request->user()->id)))
                ->with('termin.agreement')->get()->sortBy('termin.due_date'),
        ]);
    }

    /** Ringkasan satu halaman (ramah cetak). */
    public function show(Agreement $agreement, TerminFlow $termins): View
    {
        $this->authorize('view', $agreement);
        $termins->materialize($agreement); // kesepakatan aktif yang dibuat sebelum Fase 3

        $confirmations = $agreement->versions()->with('confirmations')->get()->flatMap->confirmations;

        return view('agreements.show', [
            'agreement' => $agreement,
            's' => $agreement->summary(),
            'confirmations' => $confirmations,
            'emailEditable' => ! $agreement->isDraft() && ! $agreement->effectiveVersion(),
            'pending' => $pending = $agreement->pendingVersion(),
            'pendingDiff' => $pending?->number > 1 ? $pending->diffFrom($agreement->effectiveVersion()) : null,
            'termins' => $agreement->termins()->with(['photos', 'confirmations'])->get(),
        ]);
    }

    public function submit(Request $request, Agreement $agreement, AgreementFlow $flow): RedirectResponse
    {
        $this->authorize('update', $agreement);
        $flow->submit($agreement, $request->ip(), $request->userAgent());

        return redirect()->route('agreements.show', $agreement)
            ->with('status', 'Kesepakatan diajukan. Kirim tautan ke pihak lawan.');
    }

    public function updateEmail(Request $request, Agreement $agreement, AgreementFlow $flow): RedirectResponse
    {
        $this->authorize('view', $agreement);
        $data = $request->validate(['counterparty_email' => Agreement::counterpartyEmailRules($request->user())]);
        $flow->setCounterpartyEmail($agreement, $data['counterparty_email'] ?? null);

        return redirect()->route('agreements.show', $agreement)->with('status', 'Email pihak lawan disimpan.');
    }

    /** Buat tautan baru + teks siap kirim. Tautan hanya ditampilkan sekali. */
    public function link(Agreement $agreement, ConfirmationLink $links, ConfirmationNotifier $notifier): RedirectResponse
    {
        $this->authorize('link', $agreement);

        $version = $agreement->pendingVersion();
        $url = $links->issue(ConfirmationLink::KONFIRMASI_VERSI, $version->id);

        $text = sprintf(
            'Halo %s, ini %s kerja "%s" dari %s. Mohon dicek lalu konfirmasi lewat tautan ini (berlaku %d hari): %s',
            $agreement->counterparty_name, $version->kind === 'addendum' ? 'usulan perubahan kesepakatan' : 'catatan kesepakatan',
            $agreement->title, $agreement->user->name,
            config('janji.token_ttl_days'), $url,
        );

        return redirect()->route('agreements.show', $agreement)->with([
            'tautan' => $url,
            'wa' => $notifier->send($agreement->counterparty_phone, $text),
        ]);
    }
}
