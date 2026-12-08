<?php

namespace App\Http\Controllers;

use App\Exports\BoothCheckin as ExportsBoothCheckin;
use App\Exports\PesertaExport;
use App\Exports\RamayanaPurchase;
use App\Exports\RegistrasiCheckin;
use App\Exports\SubmissionExport;
use App\Mail\EmailChanged as MailEmailChanged;
use App\Mail\OrderCreated as MailOrderCreated;
use App\Mail\PaymentConfirmed;
use App\Services\Doku;
use App\Mail\RamayanaCreated;
use App\Mail\Webmail;
use App\Models\Admin;
use App\Models\Booth;
use App\Models\BoothCheckin;
use App\Models\Broadcast;
use App\Models\Handbook;
use App\Models\HandbookCategory;
use App\Models\Ramayana;
use App\Models\Scan;
use App\Models\Schedule;
use App\Models\Speaker;
use App\Models\Submission;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WaDevice;
use App\Models\Winner;
use App\Models\Workshop;
use App\Models\WsCategory;
use App\Notifications\EmailChanged;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Calculation\Statistical\Distributions\F;
use Webklex\IMAP\Client as ClientCore;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Config;
use Symfony\Component\Mime\Email;
use Illuminate\Support\Facades\File;
use ZipArchive;

use function Symfony\Component\Clock\now;

class AdminController extends Controller
{
    public function syncQty() {
        $this->syncTicketQuantities();
        $this->syncWorkshopQuantities();

        return redirect()->back()->with([
            'message' => "Quantity tiket dan workshop berhasil disinkronkan dengan transaksi valid"
        ]);
    }

    private function syncTicketQuantities() {
        $transactions = Transaction::where('payment_status', 'PAID')
        ->orWhere('payment_status', 'PENDING')
        ->with(['ticket', 'user'])
        ->get();

        $ticketQuantities = [];
        foreach ($transactions as $trx) {
            $ticketID = $trx->ticket_id;
            $ticketQuantities[$ticketID] = ($ticketQuantities[$ticketID] ?? 0) + 1;
        }

        foreach ($ticketQuantities as $q => $qty) {
            $tick = Ticket::where('id', $q)->first();
            if ($tick) {
                $tick->update([
                    'quantity' => $tick->start_quantity - $qty,
                ]);
            }
        }
    }

    private function syncWorkshopQuantities() {
        $transactions = Transaction::where('payment_status', 'PAID')
        ->orWhere('payment_status', 'PENDING')
        ->get();

        $wsQuantities = [];
        foreach ($transactions as $trx) {
            $workshops = json_decode($trx->workshops) ?? [];
            foreach ($workshops as $ws) {
                $wsID = strval($ws->id);
                $wsQuantities[$wsID] = ($wsQuantities[$wsID] ?? 0) + 1;
            }
        }

        foreach ($wsQuantities as $q => $qty) {
            $workshop = Workshop::where('id', $q)->first();
            if ($workshop) {
                $startQuantity = $workshop->count + $workshop->quantity;
                $workshop->update([
                    'quantity' => $startQuantity - $qty,
                    'count' => $qty,
                ]);
            }
        }
    }

    public function spinnerStore(Request $request) {
        $userID = $request->user_id;

        Winner::create([
            'user_id' => $userID
        ]);

        return redirect()->back();
    }
    public function spinnerRemove($userID) {
        Winner::where('user_id', $userID)->delete();

        return redirect()->back();
    }
    public function spinner() {
        $minimumNumbers = (int)env('MINIMUM_BOOTH_SCAN');

        $winners = Winner::with(['user'])->get();
        $winnersID = $winners->pluck('user_id');

        $users = User::whereHas('transaction', function ($query) {
            // $query->where('payment_status', '*');
        })
        ->withCount([
            'booth_checkins as booth_unique_count' => function ($query) {
                $query->select(DB::raw('COUNT(DISTINCT booth_id)'));
            }
        ])
        ->having('booth_unique_count', '>=', $minimumNumbers)
        ->whereNotIn('id', $winnersID)
        ->get();

        return view('admin.spinner', [
            'users' => $users,
            'winners' => $winners,
        ]);
    }
    public function login(Request $request) {
        if ($request->method() == "GET") {
            $message = Session::get('message');
            
            return view('admin.login', [
                'message' => $message,
            ]);
        } else {
            $loggingIn = Auth::guard('admin')->attempt([
                'email' => $request->email,
                'password' => $request->password,
            ]);

            if (!$loggingIn) {
                return redirect()->back()->withErrors([
                    'Kombinasi email dan password tidak tepat'
                ]);
            }

            return redirect()->route('admin.dashboard');
        }
    }
    public function logout(Request $request) {
        Auth::guard('admin')->logout();
        return redirect()->route('admin.login')->with([
            'message' => "Berhasil logout"
        ]);
    }
    public function dashboard(Request $request) {
        $me = me('admin');
        $message = Session::get('message');
        $isValid = $request->isValid ?? false;
        $users = 0;
        $transactions = [];

        if ($isValid) {
            $users = User::whereHas('transaction', function ($query) {
                $query->where('payment_status', 'PAID');
            })->get(['ID'])->count();
            $transactions = Transaction::where('payment_status', 'PAID')->with(['ticket'])->get(['id', 'payment_amount']);
        } else {
            $users = User::all(['id'])->count();
            $transactions = Transaction::with(['ticket'])->get(['id', 'payment_amount']);
        }

        return view('admin.dashboard', [
            'me' => $me,
            'message' => $message,
            'users' => $users,
            'transactions' => $transactions,
            'isValid' => $isValid,
        ]);
    }
    public function ticket(Request $request) {
        $me = me('admin');
        $message = Session::get('message');
        $categories = TicketCategory::orderBy('name', 'ASC')->with(['tickets'])->get();

        return view('admin.ticket.index', [
            'me' => $me,
            'message' => $message,
            'categories' => $categories,
        ]);
    }
    public function booth(Request $request) {
        $me = me('admin');
        $message = Session::get('message');
        $filter = [];
        $booths = Booth::where($filter)->get();

        return view('admin.booth.index', [
            'me' => $me,
            'message' => $message,
            'booths' => $booths,
        ]);
    }
    public function speaker(Request $request) {
        $me = me('admin');
        $message = Session::get('message');
        $speakers = Speaker::orderBy('is_featured', 'DESC')
        ->orderBy('priority', 'ASC')
        ->get();

        return view('admin.speaker.index', [
            'me' => $me,
            'message' => $message,
            'request' => $request,
            'speakers' => $speakers,
        ]);
    }
    public function peserta(Request $request) {
        $me = me('admin');
        $message = Session::get('message');
        $filterCount = 0;
        $tickets = Ticket::with(['category'])
        ->orderBy('category_id', 'ASC')
        ->get();

        $u = new User();
        if ($request->q != "") {
            $u = $u->where('name', 'LIKE', "%".$request->q."%")->orWhereHas('transaction', function ($query) use ($request) {
                $query->where('id', $request->q);
            });
        }
        if ($request->category != "") {
            $u = $u->where('category', 'LIKE', '%'.$request->category.'%');
        }

        if ($request->ticket_id != null) {
            $filterCount += 1;
            $u = $u->whereHas('transaction', function ($query) use ($request) {
                $query->where('ticket_id', $request->ticket_id);
            });
        }
        if ($request->payment_status != null) {
            $filterCount += 1;
            $u = $u->whereHas('transaction', function ($query) use ($request) {
                $query->where('payment_status', $request->payment_status);
            });
        }

        $u = $u->orderBy('created_at', 'DESC');

        if ($request->qr == 1) {
            $u = $u->with([
                'transaction',
            ]);
        } else {
            $u = $u->with([
                'transaction.ticket.category' => function ($query) {
                    $query->orderBy('created_at', 'DESC');
                },
            ]);
        }

        if ($request->download == 1) {
            $users = $u->get();

            $filename = "Data_Peserta-Exported_at_" . Carbon::now()->isoFormat('DD-MMM-Y HH:mm:ss') . ".xlsx";

            $activeFilters = [];
            if ($request->q != "") $activeFilters[] = "Pencarian: " . $request->q;
            if ($request->ticket_id != null) {
                $ticket = $tickets->firstWhere('id', $request->ticket_id);
                $activeFilters[] = "Tiket: " . ($ticket ? $ticket->name : $request->ticket_id);
            }
            if ($request->payment_status != null) $activeFilters[] = "Status: " . $request->payment_status;

            return Excel::download(
                new PesertaExport([
                    'peserta' => $users,
                    'filters' => $activeFilters,
                ]),
                $filename
            );
        }

        if ($request->qr == 1) {
            $users = $u->get();

            $pages = array_chunk($users->all(), 4);

            return Pdf::loadView('pdf.qr_peserta', [
                'pages' => $pages,
            ])->stream('QR_Peserta.pdf');
        }

        $workshops = WsCategory::with(['workshops.rundown.speakers'])->get();

        $users = $u->paginate(25)->withQueryString();

        if ($request->qr == 1) {
            $filename = "QR_Peserta.pdf";
            $pages = array_chunk($users->items(), 4);

            $pdf = Pdf::loadView('pdf.qr_peserta', [
                'pages' => $pages,
            ]);

            return $pdf->stream($filename);
        }

        return view('admin.peserta.index', [
            'me' => $me,
            'message' => $message,
            'request' => $request,
            'users' => $users,
            'tickets' => $tickets,
            'workshops' => $workshops,
            'filterCount' => $filterCount,
        ]);
    }
    public function updatePeserta(Request $request, $id) {
        $u = User::where('id', $id);
        $user = $u->first();
 
        $u->update([
            'name' => $request->name,
            'email' => $request->email,
            'whatsapp' => $request->whatsapp,
            'nik' => $request->nik,
            'instansi' => $request->instansi,
            'category' => $request->category,
        ]);
 
        if ($request->has('workshops')) {
            $user->transaction()->update([
                'workshops' => $request->workshops
            ]);
            $this->syncWorkshopQuantities();
        }
 
        if ($request->email != $user->email) {
            // Send notif
            Mail::to($user->email)->send(new MailEmailChanged([
                'user' => $user,
                'email' => $request->email,
            ]));
        }
 
        return redirect()->back()->with([
            'message' => "Berhasil mengubah data peserta"
        ]);
    }
    public function handbook(Request $request) {
        $me = me('admin');
        $message = Session::get('message');

        $categories = HandbookCategory::orderBy('priority', 'DESC')->orderBy('updated_at', 'DESC')->get();
        $book = new Handbook();
        if ($request->q != "") {
            $book = $book->where('title', 'LIKE', "%".$request->q."%");
        }
        if ($request->category_id != null) {
            $book = $book->whereHas('categories', function ($query) use ($request) {
                $query->where('handbook_categories.id', $request->category_id);
            });
        }
        $handbooks = $book->orderBy('created_at', 'DESC')->with(['categories'])->get();

        if ($request->method() == "GET") {
            return view('admin.handbook.index', [
                'me' => $me,
                'message' => $message,
                'request' => $request,
                'categories' => $categories,
                'handbooks' => $handbooks,
            ]);
        } else {
            return response()->json([
                'categories' => $categories,
                'handbooks' => $handbooks,
            ]);
        }
    }
    public function broadcast(Request $request) {
        $me = me();
        $message = Session::get('message');
        $devices = WaDevice::orderBy('name', 'ASC')->get();
        $broadcasts = Broadcast::orderBy('created_at', 'DESC')
        ->with(['device'])
        ->paginate(25);

        return view('admin.broadcast.index', [
            'me' => $me,
            'message' => $message,
            'request' => $request,
            'devices' => $devices,
            'broadcasts' => $broadcasts,
        ]);
    }
    public function workshop(Request $request) {
        $me = me();
        $message = Session::get('message');
        $categories = WsCategory::with([
            'workshops.rundown.speakers',
            'workshops' => function ($query) use ($request) {
                if ($request->ticket_category != "") {
                    $query->where('ticket_category_id', $request->ticket_category);
                }
            }
        ])
        ->get();
        $ticketCategories = TicketCategory::orderBy('name', 'ASC')->get();
        $schedules = Schedule::orderBy('date', 'ASC')
        ->with([
            'rundowns' => function ($query) {
                $query->orderBy('start_time', 'ASC');
            }
        ])
        ->get();

        foreach ($categories as $c => $cat) {
            foreach ($cat->workshops as $w => $ws) {
                $transactions = Transaction::where([
                    ['payment_status', 'PAID'],
                    ['workshops', 'LIKE', '%'.$ws->title.'%']
                ])
                ->whereNotNull('workshops')
                ->whereNotNull('user_id')
                ->with([
                    'user'
                ])
                ->orderBy('created_at', 'DESC')
                ->get(['id', 'user_id']);

                $categories[$c]->workshops[$w]->transaction_count = 0;

                $userIDs = [];
                foreach ($transactions as $t => $trx) {
                    if (!in_array($trx->user_id, $userIDs)) {
                        array_push($userIDs, $trx->user_id);
                        $categories[$c]->workshops[$w]->transaction_count += 1;
                    }
                }
            }
        }

        return view('admin.workshop.index', [
            'me' => $me,
            'message' => $message,
            'request' => $request,
            'categories' => $categories,
            'ticketCategories' => $ticketCategories,
            'schedules' => $schedules,
        ]);
    }
    public function registrasiCheckin(Request $request) {
        $me = me();
        $message = Session::get('message');

        $check = Scan::orderBy('updated_at', 'DESC')->with(['user', 'transaction', 'ticket']);
        if ($request->download == 1) {
            $filename = "Data_Checkin_Registrasi-Exported_at_" . Carbon::now()->isoFormat('DD-MMM-Y') . ".xlsx";
            $checkins = $check->get();

            return Excel::download(
                new RegistrasiCheckin([
                    'checkins' => $checkins
                ]),
                $filename
            );
        }
        $checkins = $check->paginate(25);

        return view('admin.checkin.registrasi', [
            'me' => $me,
            'message' => $message,
            'request' => $request,
            'checkins' => $checkins,
        ]);
    }
    public function boothCheckin(Request $request) {
        $me = me();
        $message = Session::get('message');
        $booths = Booth::orderBy('name', 'ASC')->get();
        $filter = [];

        if ($request->booth_id != null) {
            array_push($filter, ['booth_id', $request->booth_id]);
        }
        
        $check = BoothCheckin::where($filter)->orderBy('created_at', 'DESC')->with(['user', 'booth']);
        if ($request->download == 1) {
            $filename = "Data_Checkin_Booth"."-Exported_at_" . Carbon::now()->isoFormat('DD-MMM-Y') . ".xlsx";
            $checkins = $check->get();

            return Excel::download(
                new ExportsBoothCheckin([
                    'role' => "ADMIN",
                    'checkins' => $checkins,
                ]),
                $filename
            );
        }

        $checkins = $check->paginate(25);

        return view('admin.checkin.booth', [
            'me' => $me,
            'message' => $message,
            'request' => $request,
            'booths' => $booths,
            'checkins' => $checkins,
        ]);
    }
    public function submission(Request $request, $type = '') {
        $me = me();
        $message = Session::get('message');
        $filter = [];

        if ($type != "") {
            array_push($filter, ['type', $type]);
        }
        if ($request->name != "") {
            array_push($filter, ['name', 'LIKE', '%'.$request->name.'%']);
        }

        $subm = Submission::where($filter)->orderBy('created_at', 'DESC');
        if ($request->is_download == 1) {
            $submissions = $subm->get();
            $filename = "Submission-Exported_at_" . Carbon::now()->isoFormat('DD-MMM-Y') . ".xlsx";
            return Excel::download(
                new SubmissionExport([
                    'submissions' => $submissions
                ]),
                $filename
            );
            return $submissions;
        }
        $submissions = $subm->paginate(25);

        return view('admin.submission.index', [
            'me' => $me,
            'message' => $message,
            'request' => $request,
            'type' => $type,
            'submissions' => $submissions,
        ]);
    }

    public function scan(Request $request) {
        $p = json_decode(base64_decode($request->p));
        $scan = null;
        $users = [];

        $userFilter = $request->name != "" ? [['name', 'LIKE', '%'.$request->name.'%']] : [['id', $p->user_id]];
        $users = User::where($userFilter)
        ->whereHas('transactions', function ($query) {
            $query->where('payment_status', 'PAID');
        })
        ->with([
            'transactions' => function ($query) {
                $query->where('payment_status', 'PAID');
            },
            'transactions.ticket'
        ])
        ->get();

        if ($users->count() == 0) {
            if ($request->response_type == "api") {
                return response()->json([
                    'message' => "Tidak dapat menemukan data peserta dengan transaksi valid"
                ]);
            } else {
                return redirect()->route('admin.dashboard')->withErrors(['Tidak dapat menemukan peserta dengan kata kunci "' . $request->name .'"']);
            }
        }

        $user = $users[0];
        $transaction = $users[0]->transactions[0];

        if ($request->confirm != "y") {
            $payload = [
                'request' => $request,
                'users' => $users,
                'trx' => $transaction,
                'user' => @$user ?? null,
                'p' => $p != null ? base64_encode(json_encode($p)) : base64_encode(json_encode([
                    'trx_id' => $transaction->id,
                    'user_id' => $user->id,
                ]))
            ];
            if ($request->response_type == "api") {
                return response()->json($payload);
            } else {
                return view('admin.scan', $payload);
            }
        } else {
            $sc = Scan::where([
                ['user_id', $user->id],
                ['transaction_id', $transaction->id],
            ]);
            $check = $sc->first();
            $hasCheckedIn = $check != null;

            if ($hasCheckedIn) {
                $sc->update([
                    'updated_at' => now()
                ]);

                $scan = $sc->with(['user', 'transaction', 'ticket'])->first();
            } else {
                $scan = Scan::create([
                    'user_id' => $transaction->user_id,
                    'transaction_id' => $p->trx_id,
                    'ticket_id' => $transaction->ticket_id,
                ]);
                $scan = Scan::where('id', $scan->id)->with(['user', 'transaction', 'ticket'])->first();
            }

            if ($request->response_type == "api") {
                return response()->json([
                    'scan' => $scan,
                    'message' => "Berhasil scan"
                ]);
            } else {
                return redirect()->route('admin.checkin.registrasi')->with([
                    'message' => "Berhasil scan"
                ]);
            }
        }
    }
    public function scanx(Request $request) {
        $p = json_decode(base64_decode($request->p));
        $trx = null;
        $transaction = null;
        $scan = null;
        $user = null;
        $users = [];

        if ($request->name != "") {
            $users = User::where('name', 'LIKE', '%'.$request->name.'%')->get();
            $user = $users[0];
            $trx = Transaction::where('user_id', @$user->id);
            $transaction = $trx->with(['user', 'ticket'])->first();
        } else {
            $user = User::where('id', $p->user_id)->first();
            $trx = Transaction::where('id', $p->trx_id);
            $transaction = $trx->with(['user', 'ticket'])->first();
        }

        if ($user == null || $transaction == null) {
            return redirect()->route('admin.dashboard')->withErrors(['Tidak dapat menemukan peserta dengan kata kunci "' . $request->name .'"']);
        }
        
        $sc = Scan::where([
            ['user_id', $user->id],
            ['transaction_id', $transaction->id],
        ]);
        $check = $sc->first();
        $hasCheckedIn = $check != null;

        if (
            $transaction != null && 
            $transaction->payment_status == "PAID"
        ) {

            if ($request->confirm != "y") {
                if (count($users) > 1) {
                    $users = array_splice($users, 0, 1);
                }
                return view('admin.scan', [
                    'request' => $request,
                    'users' => $users,
                    'trx' => $transaction,
                    'p' => $p != null ? base64_encode(json_encode($p)) : base64_encode(json_encode([
                        'trx_id' => $transaction->id,
                        'user_id' => $user->id,
                    ]))
                ]);
            }

            if ($hasCheckedIn) {
                $sc->update([
                    'updated_at' => now()
                ]);

                $scan = $sc->with(['user', 'transaction', 'ticket'])->first();
            } else {
                $scan = Scan::create([
                    'user_id' => $transaction->user_id,
                    'transaction_id' => $p->trx_id,
                    'ticket_id' => $transaction->ticket_id,
                ]);
                $scan = Scan::where('id', $scan->id)->with(['user', 'transaction', 'ticket'])->first();
            }

            if ($request->response_type == "api") {
                return response()->json([
                    'scan' => $scan,
                    'message' => "Berhasil scan"
                ]);
            } else {
                return redirect()->route('admin.checkin.registrasi')->with([
                    'message' => "Berhasil scan"
                ]);
            }
        } else {
            $message = "Gagal melakukan scan";
            if ($transaction == null || $transaction->payment_status != "PAID") {
                $message = "Transaksi ".$user->name." tidak valid";
            }

            if ($request->response_type == "api") {
                return response()->json([
                    'scan' => $scan,
                    'message' => $message
                ]);
            } else {
                return redirect()->route('admin.dashboard')->withErrors([
                    $message,
                ]);
            }
        }
    }

    public function admins(Request $request) {
        $message = Session::get('message');
        $filter = [];
        $me = me('admin');

        if ($request->role != "") {
            array_push($filter, ['role', $request->role]);
        }

        $admins = Admin::where($filter)->orderBy('name', 'ASC')->get();

        return view('admin.index', [
            'request' => $request,
            'message' => $message,
            'admins' => $admins,
            'me' => $me,
        ]);
    }
    public function schedule(Request $request) {
        $me = me();
        $message = Session::get('message');

        $schedules = Schedule::with(['rundowns' => function ($query) {
            $query->orderBy('start_time', 'ASC');
        }])
        ->orderBy('date', 'ASC')
        ->get();

        // Getting available date slots
        $availableDates = [];
        $periods = CarbonPeriod::create(env('START_DATE'), env('END_DATE'));
        foreach ($periods as $period) {
            if (
                !in_array(
                    $period->format('Y-m-d'),
                    $schedules->pluck('date')->toArray()
                )
            ) {
                array_push($availableDates, $period->format('Y-m-d'));
            }
        }

        return view('admin.schedule.index', [
            'me' => $me,
            'message' => $message,
            'schedules' => $schedules,
            'availableDates' => $availableDates,
        ]);
    }
    public function ramayana(Request $request) {
        $me = me('admin');
        $trans = Ramayana::orderBy('created_at', 'DESC');

        if ($request->download == 1) {
            $filename = "Tiket_Ramayana-Exported_at_" . Carbon::now()->isoFormat('DD-MMM-Y') . ".xlsx";
            $transactions = $trans->get();

            return Excel::download(
                new RamayanaPurchase([
                    'transactions' => $transactions
                ]),
                $filename
            );
        }

        $transactions = $trans->paginate(25);

        return view('admin.ramayana.index', [
            'me' => $me,
            'transactions' => $transactions,
        ]);
    }
    public function ramayanaSettings(Request $request) {
        $me = me('admin');

        if ($request->method() == "GET") {
            $message = Session::get('message');

            return view('admin.ramayana.settings', [
                'me' => $me,
                'message' => $message,
            ]);
        } else {
            $toChange = ['RAMAYANA_PRICE', 'RAMAYANA_PLACE', 'RAMAYANA_TIME'];
            foreach ($toChange as $item) {
                changeEnv($item, $request->{$item});
            }

            return redirect()->back()->with([
                'message' => "Berhasil menyimpan perubahan"
            ]);
        }
    }
    public function parseMailHeader($raw) {
        $headers = [];
        $lines = preg_split("/\r\n|\n|\r/", $raw);

        $currentKey = null;

        foreach ($lines as $line) {
            // Skip empty lines
            if (trim($line) === '') continue;

            // Check if this is a continuation line (starts with space or tab)
            if (preg_match('/^\s+/', $line) && $currentKey !== null) {
                $headers[$currentKey] .= ' ' . trim($line);
                continue;
            }

            // Split only on FIRST colon
            $parts = explode(':', $line, 2);

            if (count($parts) === 2) {
                $key = trim($parts[0]);
                $value = trim($parts[1]);

                $headers[$key] = $value;
                $currentKey = $key;
            }
        }

        return $headers;
    }
    public function mailInboxFetch(Request $request) {
        $cfg = config('imap.accounts.default');

        Log::info('a');
        $cm = new ClientManager(config('imap'));
        $client = $cm->make([
            'host'          => $cfg['host'],
            'port'          => $cfg['port'],
            'encryption'    => $cfg['encryption'],
            'validate_cert' => false,
            'username'      => env('IMAP_USERNAME'),
            'password'      => env('IMAP_PASSWORD'),
            'protocol'      => 'imap',
        ]);
        $client->connect();
        Log::info('b');

        $page        = $request->page ?? 1;
        $perPage     = 25;
        $targetEmail = "pitperabdin";
        $canNext     = false;

        Log::info('c');
        $folder      = $client->getFolder('INBOX');
        Log::info('d');
        $messagesRaw = $folder->messages()
            ->all()
            ->setFetchOrder('desc')
            ->limit($perPage, $page)
            ->setFetchFlags(true)
            // ->leaveUnread()
            ->get();

            Log::info('e');
        $imapStream = imap_open(
            '{imap.mail.me.com:993/imap/ssl/novalidate-cert}INBOX',
            env('IMAP_USERNAME'),
            env('IMAP_PASSWORD')
        );

        $messages = [];
        Log::info('f');
        Log::info(json_encode($messagesRaw, JSON_PRETTY_PRINT));
        foreach ($messagesRaw as $msg) {
            $raw     = $msg->header->raw;
            $uid     = $msg->getUid();
            $headers = $this->parseMailHeader($raw);

            if (!strpos($headers['Original-recipient'] ?? '', $targetEmail)) {
                continue;
            }

            $structure   = imap_fetchstructure($imapStream, $uid, FT_UID);

            $bodies      = ['plain' => null, 'html' => null];
            $attachments = [];

            $this->parseImapParts($imapStream, $uid, $structure, '', $bodies, $attachments, true);

            $messages[] = [
                'uid'         => $uid,
                'headers'     => $headers,
                'bodies'      => $bodies,
                'flags'       => $msg->flags,
                'attachments' => $attachments,
            ];
        }
        Log::info('g');

        imap_close($imapStream);
        Log::info('h');

        $messages = array_reverse($messages);

        if (count($messages) === $perPage) {
            $canNext = true;
        }

        return response()->json([
            'messages' => $messages,
            'can_next' => $canNext,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function parseImapParts(
        $imapStream,
        int $uid,
        object $structure,
        string $partNum,
        array &$bodies,
        array &$attachments,
        bool $loadAttachmentData = true
    ): void {
        // If this part has sub-parts, recurse into them
        if (isset($structure->parts)) {
            foreach ($structure->parts as $index => $part) {
                $childPartNum = $partNum === ''
                    ? (string) ($index + 1)
                    : $partNum . '.' . ($index + 1);

                $this->parseImapParts($imapStream, $uid, $part, $childPartNum, $bodies, $attachments, $loadAttachmentData);
            }
            return;
        }

        // Leaf part — fetch its content
        $fetchNum = $partNum === '' ? '1' : $partNum;
        $rawBody  = imap_fetchbody($imapStream, $uid, $fetchNum, FT_UID | FT_PEEK);
        $decoded  = $this->decodePartBody($rawBody, $structure->encoding ?? 0);

        // Check if it's an attachment
        $filename = null;

        if (!empty($structure->dparameters)) {
            foreach ($structure->dparameters as $param) {
                if (strtolower($param->attribute) === 'filename') {
                    $filename = $param->value;
                }
            }
        }

        if (!$filename && !empty($structure->parameters)) {
            foreach ($structure->parameters as $param) {
                if (strtolower($param->attribute) === 'name') {
                    $filename = $param->value;
                }
            }
        }

        if ($filename) {
            $attachment = [
                'filename' => $filename,
                'mimeType' => strtolower($structure->subtype ?? ''),
                'size'     => strlen($decoded),
            ];
            if ($loadAttachmentData) {
                $attachment['data'] = base64_encode($decoded);
            }
            $attachments[] = $attachment;
            return;
        }

        // It's a body part
        if (($structure->type ?? -1) === 0) { // type 0 = text
            $subtype = strtolower($structure->subtype ?? '');
            if ($subtype === 'html' && $bodies['html'] === null) {
                $bodies['html'] = $decoded;
            } elseif ($subtype === 'plain' && $bodies['plain'] === null) {
                $bodies['plain'] = $decoded;
            }
        }
    }

    private function decodePartBody(string $body, int $encoding): string
    {
        return match ($encoding) {
            3       => base64_decode($body),
            4       => quoted_printable_decode($body),
            default => $body,
        };
    }
    public function mailOutboxList(Request $request) {
        try {
            $cfg = config('imap.accounts.default');

            $cm = new ClientManager(config('imap'));
            $client = $cm->make([
                'host'          => $cfg['host'],
                'port'          => $cfg['port'],
                'encryption'    => $cfg['encryption'],
                'validate_cert' => false,
                'username'      => env('IMAP_USERNAME'),
                'password'      => env('IMAP_PASSWORD'),
                'protocol'      => 'imap',
            ]);
            $client->connect();

            $page        = $request->page ?? 1;
            $perPage     = 25;
            $targetEmail = "pitperabdin";
            $canNext     = false;

            $folder      = $client->getFolder('Sent Messages');
            $messagesRaw = $folder->messages()
            ->all()
                ->limit($perPage, $page)
                ->setFetchFlags(true)
                ->leaveUnread()
                ->get();

            $messages = [];

            foreach ($messagesRaw as $msg) {
                $uid     = $msg->getUid();
                $subject = $msg->getSubject();
                $from    = $msg->getFrom()[0]->mail ?? '';
                $date    = $msg->getDate();
                $flags   = $msg->getFlags();

                if (!strpos($from, $targetEmail)) {
                    continue;
                }

                $messages[] = [
                    'uid'     => $uid,
                    'subject' => $subject,
                    'from'    => $from,
                    'date'    => $date,
                    'flags'   => $flags,
                ];
            }

            $messages = array_reverse($messages);

            if (count($messages) === $perPage) {
                $canNext = true;
            }

            return response()->json([
                'messages' => $messages,
                'can_next' => $canNext,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function mailOutboxDetail(Request $request, $uid) {
        try {
            $cfg = config('imap.accounts.default');

            $cm = new ClientManager(config('imap'));
            $client = $cm->make([
                'host'          => $cfg['host'],
                'port'          => $cfg['port'],
                'encryption'    => $cfg['encryption'],
                'validate_cert' => false,
                'username'      => env('IMAP_USERNAME'),
                'password'      => env('IMAP_PASSWORD'),
                'protocol'      => 'imap',
            ]);
            $client->connect();

            $folder = $client->getFolder('Sent Messages');
            $msg = $folder->messages()->getMessage($uid);

            if (!$msg) {
                return response()->json(['error' => 'Message not found'], 404);
            }

            $raw     = $msg->header->raw;
            $headers = $this->parseMailHeader($raw);

            $imapStream = imap_open(
                '{imap.mail.me.com:993/imap/ssl/novalidate-cert}Sent Messages',
                env('IMAP_USERNAME'),
                env('IMAP_PASSWORD')
            );

            $structure   = imap_fetchstructure($imapStream, $uid, FT_UID);
            $bodies      = ['plain' => null, 'html' => null];
            $attachments = [];

            $this->parseImapParts($imapStream, $uid, $structure, '', $bodies, $attachments, true); // Load attachment data

            imap_close($imapStream);

            return response()->json([
                'uid'         => $uid,
                'headers'     => $headers,
                'bodies'      => $bodies,
                'flags'       => $msg->flags,
                'attachments' => $attachments,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function mailInbox(Request $request) {
        $me = me('admin');
        $message = Session::get('message');

        return view('admin.mail.inbox', [
            'me' => $me,
            'message' => $message,
        ]);
    }
    public function mailOutbox(Request $request) {
        $me = me('admin');
        $message = Session::get('message');

        return view('admin.mail.outbox', [
            'me' => $me,
            'message' => $message,
        ]);
    }
    public function mailCompose(Request $request) {
        return view('admin.mail.compose');
    }

    public function mailComposeSend(Request $request) {

        $body = $request->body;
        $bodies = explode(PHP_EOL, $body);
        $attachments = [];

        // 📎 Upload attachments
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $attach) {
                $fileName = time() . '_' . $attach->getClientOriginalName();
                $path = public_path('storage/webmail_attachments/');

                $attach->move($path, $fileName);
                $attachments[] = $path . $fileName;
            }
        }

        $htmlContent = view('emails.webmail', [
            'bodies' => $bodies,
            'subject' => $request->subject,
            'uris' => $attachments
        ])->render();

        $plainText = implode("\n", $bodies);

        // 🧱 Build RAW MIME (for IMAP append)
        $email = (new Email())
            ->from(config('mail.from.address'))
            ->to($request->to)
            ->subject($request->subject)
            ->html($htmlContent, 'text/html')
            ->text($plainText, 'text/plain');

        foreach ($attachments as $file) {
            $email->attachFromPath($file);
        }

        $rawMime = $email->toString();

        // 📤 Send via SMTP (Laravel Mailable)
        Mail::to($request->to)->send(new Webmail([
            'bodies' => $bodies,
            'subject' => $request->subject,
            'uris' => $attachments
        ]));

        // 📥 Append to iCloud "Sent Messages"
        try {
            $cfg = config('imap.accounts.default');

            $cm = new ClientManager(config('imap'));
            $client = $cm->make([
                'host' => $cfg['host'],
                'port' => $cfg['port'],
                'encryption' => $cfg['encryption'],
                'validate_cert' => false,
                'username' => env('IMAP_USERNAME'),
                'password' => env('IMAP_PASSWORD'),
                'protocol' => 'imap',
            ]);
            $client->connect();

            $folder = $client->getFolder('Sent Messages');

            $folder->appendMessage($rawMime, ['Seen']);

        } catch (\Exception $e) {
            Log::error('IMAP append failed: ' . $e->getMessage());
        }

        // 🧹 Delete uploaded attachments
        foreach ($attachments as $file) {
            if (file_exists($file)) {
                Storage::delete('public/storage/' . $attach);
            }
        }

        return redirect()->route('admin.mail.outbox')->with([
            'message' => "Email berhasil dikirim ke " . $request->to,
        ]);
    }

    public function store(Request $request) {
        $admin = Admin::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role' => $request->role,
        ]);

        return redirect()->back()->with([
            'message' => "Berhasil menambahkan " . $admin->name . " sebagai " . $request->role,
        ]);
    }
    public function delete($id) {
        $adm = Admin::where('id', $id);
        $admin = $adm->first();

        $adm->delete();

        return redirect()->back()->with([
            'message' => "Berhasil menghapus " . $admin->name 
        ]);
    }
    public function update(Request $request, $id) {
        $me = me('admin');
        $adm = Admin::where('id', $id);
        $admin = $adm->first();
        $passwordChanged = false;

        $toUpdate = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        if ($request->password != "") {
            $toUpdate['password'] = bcrypt($request->password);
            $passwordChanged = true;
        }

        $adm->update($toUpdate);

        if ($passwordChanged && $me->id == $id) {
            Auth::guard('admin')->logout();

            return redirect()->route('admin.login')->with([
                'message' => "Mohon login kembali dengan password baru"
            ]);
        }

        return redirect()->back()->with([
            'message' => "Berhasil mengubah " . $admin->name 
        ]);
    }

    public function generalSettings(Request $request) {
        if ($request->method() == "GET") {
            $message = Session::get('message');
            return view('admin.settings.general', [
                'message' => $message,
            ]);
        } else {
            $toChange = ['EVENT_NAME', 'EVENT_DATES', 'EVENT_PLACE', 'EMAIL', 'PHONE', 'MINIMUM_BOOTH_SCAN'];
            foreach ($toChange as $item) {
                changeEnv($item, $request->{$item});
            }

            return redirect()->back()->with([
                'message' => "Berhasil menyimpan pengaturan"
            ]);
        }
    }
    public function midtransMode($mode) {
        changeEnv('MIDTRANS_MODE', $mode);
        
        return redirect()->back()->with([
            'message' => "Berhasil mengubah mode Midtrans"
        ]);
    }
    public function dokuMode($mode) {
        changeEnv('DOKU_MODE', strtolower($mode));
        
        return redirect()->back()->with([
            'message' => "Berhasil mengubah mode Midtrans"
        ]);
    }
    public function midtransSettings(Request $request) {
        if ($request->method() == "GET") {
            $message = Session::get('message');
            return view('admin.settings.midtrans', [
                'message' => $message,
            ]);
        } else {
            $mode = env('MIDTRANS_MODE');
            $keysToChange = [
                'MIDTRANS_MERCHANT_ID',
                'MIDTRANS_SERVER_KEY_' . $mode,
                'MIDTRANS_CLIENT_KEY_' . $mode,
            ];

            foreach ($keysToChange as $key) {
                changeEnv($key, $request->{$key});
            }

            return redirect()->back()->with([
                'message' => "Berhasil menyimpan pengaturan Midtrans"
            ]);
        }
    }
    public function dokuSettings(Request $request) {
        if ($request->method() == "GET") {
            $message = Session::get('message');
            return view('admin.settings.doku', [
                'message' => $message,
            ]);
        } else {
            $mode = env('MIDTRANS_MODE');
            $keysToChange = [
                'DOKU_CLIENT_ID',
                'DOKU_SECRET_KEY',
                'DOKU_API_KEY'
            ];

            foreach ($keysToChange as $key) {
                changeEnv($key, $request->{$key});
            }

            return redirect()->back()->with([
                'message' => "Berhasil menyimpan pengaturan Midtrans"
            ]);
        }
    }
    public function emailSettings(Request $request) {
        if ($request->method() == "GET") {
            $message = Session::get('message');
            return view('admin.settings.email', [
                'message' => $message,
            ]);
        } else {
            $toChange = ['MAIL_HOST', 'MAIL_USERNAME', 'MAIL_PASSWORD'];
            foreach ($toChange as $item) {
                changeEnv($item, $request->{$item});
            }

            return redirect()->back()->with([
                'message' => "Berhasil menyimpan pengaturan"
            ]);
        }
    }
    public function whatsappSettings(Request $request) {
        $devices = WaDevice::orderBy('created_at', 'DESC')->get();
        $message = Session::get('message');

        return view('admin.settings.whatsapp.index', [
            'devices' => $devices,
            'message' => $message,
        ]);
    }

    public function backupSettings(Request $request) {
        if ($request->method() == "GET") {
            return view('admin.settings.backup', [
                'message' => Session::get('message'),
            ]);
        }

        // action=backup will trigger backup creation
        if ($request->has('action') && $request->action == 'backup') {
            $tablesRaw = DB::select('SHOW TABLES');
            $tables = [];
            foreach ($tablesRaw as $row) {
                $rowArr = (array)$row;
                $tables[] = array_values($rowArr)[0];
            }

            $tmpDir = storage_path('app/backups/tmp_' . uniqid());
            File::makeDirectory($tmpDir, 0755, true);

            foreach ($tables as $table) {
                $rows = DB::table($table)->get()->map(function ($r) { return (array)$r; })->toArray();
                File::put($tmpDir . '/' . $table . '.json', json_encode($rows));
            }

            $zipName = 'backup_' . Carbon::now()->format('YmdHis') . '.zip';
            $zipPath = storage_path('app/backups/' . $zipName);

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE) === true) {
                // add json dumps
                $files = File::files($tmpDir);
                foreach ($files as $f) {
                    $zip->addFile($f->getPathname(), $f->getFilename());
                }

                // include public/storage directory (if exists)
                $publicStorage = public_path('storage');
                if (File::exists($publicStorage)) {
                    $all = File::allFiles($publicStorage);
                    foreach ($all as $f) {
                        $abs = $f->getPathname();
                        $relative = ltrim(str_replace($publicStorage, '', $abs), DIRECTORY_SEPARATOR);
                        $zip->addFile($abs, 'public_storage/' . $relative);
                    }

                    // also add empty directories under public/storage
                    $dirs = File::allDirectories($publicStorage);
                    foreach ($dirs as $d) {
                        $relDir = ltrim(str_replace($publicStorage, '', $d), DIRECTORY_SEPARATOR);
                        if ($relDir != '') {
                            $zip->addEmptyDir('public_storage/' . $relDir);
                        }
                    }
                }

                $zip->close();
            }

            File::deleteDirectory($tmpDir);

            // Return the ZIP as a download and delete it after sending
            return response()->download($zipPath, $zipName)->deleteFileAfterSend(true);
        }

        return redirect()->back();
    }

    public function restoreSettings(Request $request) {
        if (!$request->hasFile('restore_file')) {
            return redirect()->back()->withErrors(['Tidak ada file yang diupload']);
        }

        $file = $request->file('restore_file');
        $name = 'restore_upload_' . uniqid() . '.zip';
        $stored = null;
        $zipPath = storage_path('app/backups/' . $name);

        // Try storing the file and record results. Provide multiple fallbacks.
        $attempts = [];

        // 1) default storeAs
        try {
            $stored = $file->storeAs('backups', $name);
            $attempts['storeAs'] = $stored;
        } catch (\Exception $e) {
            $attempts['storeAs_exception'] = $e->getMessage();
        }

        // 2) try move()
        if (!File::exists($zipPath) || !is_readable($zipPath)) {
            try {
                $moved = $file->move(storage_path('app/backups'), $name);
                $attempts['move'] = $moved ? 'ok' : 'failed';
            } catch (\Exception $e) {
                $attempts['move_exception'] = $e->getMessage();
            }
        }

        // 3) try copy via real path
        if ((!File::exists($zipPath) || !is_readable($zipPath)) && $file->getRealPath()) {
            try {
                File::copy($file->getRealPath(), $zipPath);
                $attempts['copy_realpath'] = 'ok';
            } catch (\Exception $e) {
                $attempts['copy_realpath_exception'] = $e->getMessage();
            }
        }

        // 4) try stream copy as last resort
        if (!File::exists($zipPath) || !is_readable($zipPath)) {
            try {
                $streamIn = $file->openFile('r');
                $out = fopen($zipPath, 'wb');
                while (!$streamIn->eof()) {
                    fwrite($out, $streamIn->fgets());
                }
                fclose($out);
                $attempts['stream_copy'] = 'ok';
            } catch (\Exception $e) {
                $attempts['stream_copy_exception'] = $e->getMessage();
            }
        }

        // Diagnostic logging
        try {
            $size = File::exists($zipPath) ? File::size($zipPath) : null;
        } catch (\Exception $e) {
            $size = null;
        }
        
        $tmpDir = storage_path('app/backups/restore_' . uniqid());
        File::makeDirectory($tmpDir, 0755, true);

        // basic file checks
        if (!File::exists($zipPath) || File::size($zipPath) === 0) {
            File::delete($zipPath);
            File::deleteDirectory($tmpDir);
            return redirect()->back()->withErrors(['File zip tidak valid atau kosong']);
        }

        $zip = new ZipArchive();
        $res = $zip->open($zipPath);
        if ($res === true) {
            $zip->extractTo($tmpDir);
            $zip->close();
        } else {
            File::delete($zipPath);
            File::deleteDirectory($tmpDir);
            return redirect()->back()->withErrors(['File zip tidak valid (kode: ' . $res . ')']);
        }

        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        $files = File::files($tmpDir);
        foreach ($files as $f) {
            $table = pathinfo($f->getFilename(), PATHINFO_FILENAME);
            $content = File::get($f->getPathname());
            $rows = json_decode($content, true);
            if (is_array($rows)) {
                DB::table($table)->truncate();
                if (count($rows) > 0) {
                    $chunks = array_chunk($rows, 1000);
                    foreach ($chunks as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
            }
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        File::delete($zipPath);
        File::deleteDirectory($tmpDir);

        return redirect()->back()->with([
            'message' => 'Restore selesai',
        ]);
    }

    // Restore directly from an existing file in storage/app/backups
    public function restoreFromStorage(Request $request) {
        $filename = $request->input('filename');
        if (!$filename) {
            return redirect()->back()->withErrors(['Tidak ada nama file diberikan']);
        }

        $zipPath = storage_path('app/backups/' . $filename);
        if (!File::exists($zipPath)) {
            return redirect()->back()->withErrors(['File tidak ditemukan di storage/backups']);
        }

        $tmpDir = storage_path('app/backups/restore_' . uniqid());
        File::makeDirectory($tmpDir, 0755, true);

        $zip = new ZipArchive();
        $res = $zip->open($zipPath);
        if ($res === true) {
            $zip->extractTo($tmpDir);
            $zip->close();
        } else {
            File::deleteDirectory($tmpDir);
            return redirect()->back()->withErrors(['File zip tidak dapat dibuka (kode: ' . $res . ')']);
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        $files = File::files($tmpDir);
        foreach ($files as $f) {
            $table = pathinfo($f->getFilename(), PATHINFO_FILENAME);
            $content = File::get($f->getPathname());
            $rows = json_decode($content, true);
            if (is_array($rows)) {
                DB::table($table)->truncate();
                if (count($rows) > 0) {
                    $chunks = array_chunk($rows, 1000);
                    foreach ($chunks as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
            }
        }

        DB::statement('SET_FOREIGN_KEY_CHECKS=1');

        File::deleteDirectory($tmpDir);

        return redirect()->back()->with(['message' => 'Restore from storage selesai']);
    }

    // Restore by accepting raw binary stream (application/octet-stream) in request body
    // Use curl: curl --data-binary @backup.zip "http://host/admin/settings/restore-stream?filename=backup.zip"
    public function restoreFromStream(Request $request) {
        $filename = $request->query('filename') ?? $request->header('X-Filename');
        if (!$filename) {
            return response()->json(['error' => 'filename required'], 400);
        }

        $zipPath = storage_path('app/backups/' . basename($filename));

        // Read raw body
        $content = $request->getContent();

        if ($content === false || strlen($content) === 0) {
            Log::error('restoreFromStream: empty body');
            return response()->json(['error' => 'empty body'], 400);
        }

        try {
            File::put($zipPath, $content);
        } catch (\Exception $e) {
            Log::error('restoreFromStream: write failed', ['err' => $e->getMessage()]);
            return response()->json(['error' => 'failed to write file'], 500);
        }

        Log::info('restoreFromStream saved', ['path' => $zipPath, 'size' => File::size($zipPath)]);

        // reuse restoreFromStorage logic by creating a fake request
        $fake = new Request();
        $fake->replace(['filename' => basename($filename)]);

        return $this->restoreFromStorage($fake);
    }
    public function removeWhatsapp(Request $request, $id) {
        $dev = WaDevice::where('id', $id);
        $device = $dev->first();

        $dev->delete();

        Http::post(env('WA_URL') . "/disconnect", [
            'client_id' => $device->client_id,
        ]);

        return redirect()->back()->with([
            'message' => "Berhasil menghapus perangkat " . $device->name,
        ]);
    }
    public function setWhatsappPrimary(Request $request, $id) {
        $dev = WaDevice::where('id', $id);
        $device = $dev->first();

        $devices = WaDevice::where([])->update(['is_primary' => false]);

        $dev->update([
            'is_primary' => true,
        ]);

        return redirect()->back()->with([
            'message' => "Berhasil menjadikan perangkat " . $device->name . " sebagai utama",
        ]);
    }
    public function callbackDoku(Request $request, $method = 'va') {
        $order = (array) ($request->order ?? []);
        $invoiceNumber = $order['invoice_number'] ?? $request->invoice_number ?? $request->order_id ?? null;

        if (!$invoiceNumber) {
            return response()->json(['message' => 'missing invoice_number'], 400);
        }

        if (str_starts_with($invoiceNumber, 'RMY_')) {
            $trx = Ramayana::where('ref', $invoiceNumber);
            $transaction = $trx->first();

            if ($transaction && $transaction->payment_status != 'PAID') {
                $trx->update([
                    'payment_status' => 'PAID',
                    'payment_payload' => json_encode($request->all()),
                ]);

                Mail::to($transaction->email)->send(new RamayanaCreated([
                    'data' => $transaction,
                ]));
            }

            return response()->json([
                'message' => 'ok'
            ]);
        }

        $trx = Transaction::where('invoice_number', $invoiceNumber);
        $transaction = $trx->with(['user', 'ticket'])->first();
        if (!$transaction) {
            return response()->json(['message' => 'transaction not found'], 404);
        }
        $user = $transaction->user;

        $trx->update([
            'payment_status' => "PAID"
        ]);

        // Create a pdf invoice first based on `$trx` data, then attach in the `PaymentConfirmed` mailable
        $pdf = Pdf::loadView('pdf.invoice', [
            'trx' => $trx,
        ]);
        $pdfData = $pdf->output();

        Mail::to($transaction->user->email)->send(new PaymentConfirmed([
            'trx' => $transaction,
            'pdfData' => $pdfData,
        ]));

        $device = WaDevice::where('is_primary', true)->first();

        $qrString = base64_encode(json_encode([
            'trx_id' => $transaction->id,
            'user_id' => $user->id,
        ]));
        $qrLink = "https://api.qrserver.com/v1/create-qr-code/?data=$qrString&size=256x256";

        if ($device != null) {
            Http::post(env('WA_URL') . "/send", [
                'client_id' => $device->client_id,
                'destination' => "62".$user->whatsapp,
                'image' => $qrLink,
                'message' => "Yth. " . $user->name . "

" .
                                'Kami ingin mengkonfirmasi bahwa pembayaran Anda untuk PIT PERABDIN - ASAR ELC 2026 telah berhasil.'.
                                'Sebagai bukti transaksi, kami lampirkan kode QR yang akan digunakan saat registrasi ulang di lokasi acara. Mohon simpan kode QR ini dengan baik dan tunjukkan kepada petugas registrasi saat kedatangan.'.
                                "Jika Anda memiliki pertanyaan atau memerlukan bantuan, jangan ragu untuk menghubungi kami di " . env("EMAIL") . " atau " . env("PHONE") . ".

" .
                                "Terima kasih atas partisipasi Anda

" .
                                "Hormat Kami,
 " .
                                "Panitia PIT PERABDIN - ASAR ELC 2026"
            ]);
        }

        return response()->json([
            'message' => "ok"
        ]);
    }
public function callbackMidtrans(Request $request) {
        $status = strtoupper($request->transaction_status);
        $orderID = $request->order_id;
        $ords = explode("_", $orderID);

        if ($status == "SETTLEMENT") {
            if ($ords[0] == "RMY") {
                $trx = Ramayana::where('ref', $orderID);
                $transaction = $trx->first();

                Mail::to($transaction->email)->send(new RamayanaCreated([
                    'data' => $transaction,
                ]));

                $trx->update([
                    'payment_status' => "PAID",
                ]);
            } else {
                $trxID = substr($orderID, 12);

                $trx = Transaction::where('id', $trxID);
                $transaction = $trx->with(['user'])->first();

                Mail::to($transaction->user->email)->send(new PaymentConfirmed([
                    'trx' => $transaction
                ]));

                $trx->update([
                    'payment_status' => "PAID"
                ]);
            }
        }

        return $status;
    }
    public function callbackWa(Request $request) {
        $devices = WaDevice::all(['id']);
        $isPrimary = $devices->count() > 0 ? false : true;

        $device = WaDevice::create([
            'client_id' => $request->client_id,
            'name' => $request->name,
            'number' => $request->number,
            'profile_picture' => $request->profile_picture,
            'is_primary' => $isPrimary,
        ]);

        return response()->json([
            'ok',
        ]);
    }

    public function recreateRegistration(Request $request) {
        $users = collect();
        if ($request->filled('name')) {
            $users = User::where('name', 'LIKE', '%' . $request->name . '%')
                ->with(['transaction.ticket'])
                ->get();
        }

        return view('admin.recreate_registration', [
            'users' => $users,
            'request' => $request,
            'message' => session('message'),
        ]);
    }

    public function recreateRegistrationConfirm(Request $request, $id) {
        $transaction = Transaction::where('id', $id)->with(['user', 'ticket'])->firstOrFail();

        return view('admin.recreate_registration_confirm', [
            'transaction' => $transaction,
        ]);
    }

    public function recreateRegistrationExecute(Request $request, $id) {
        $trx = Transaction::where('id', $id);
        $transaction = $trx->with(['user', 'ticket'])->firstOrFail();
        $user = $transaction->user;

        $orderID = "PIT_" . date('Ymd') . $transaction->id;
        $emailDomain = explode("@", $user->email)[1];
        $amount = $transaction->payment_amount;
        if (env('DOKU_MODE') != "live" || $emailDomain == 'pitperabdinasarelc2026.com') {
            $amount = 10000;
        }

        $doku = new Doku();
        $payment = $doku->checkout([
            'invoice_number' => $orderID,
            'amount' => $amount,
            'customer' => [
                'name' => $user->name,
                'email' => $user->email,
            ]
        ]);
        $payment['order_id'] = $orderID;
        
        Log::info(json_encode($payment));
        $trx->update([
            'payment_payload' => json_encode($payment),
            'invoice_number' => $orderID,
            'payment_status' => 'PENDING',
            'expired_at' => Carbon::now()->addMinutes((int)env('PAYMENT_EXPIRATION'))->format('Y-m-d H:i:s'),
        ]);

        $transaction = $trx->with(['ticket', 'user'])->first();

        Mail::to($user->email)->send(new MailOrderCreated([
            'user' => $user,
            'trx' => $transaction,
        ]));

        return redirect()->route('admin.recreate-registration')->with([
            'message' => "Berhasil membuat ulang invoice DOKU dan mengirim email notifikasi ke " . $user->email,
        ]);
    }

    public function foHome() {
        return view('fo.home');
    }

    public function register(Request $request, $step = 'detail') {
        if (env('REGISTER') != 1) {
            // return view('under_construction');
        }
        $payload = json_decode(base64_decode($request->p), true) ?? [];
        $me = me();

        if ($step == "welcome") {
            if ($request->method() == "GET") {
                $categories = TicketCategory::with([
                    'tickets.category',
                    'tickets' => function ($query) {
                        $query->where([
                            ['quantity', '>', 0],
                            ['visible', true]
                        ]);
                    }
                ])->get();
                $workshops = WsCategory::with([
                    'workshops.rundown.speakers',
                    'workshops' => function ($query) {
                        $query->where('quantity', '>', 0);
                    }
                ])
                ->get();

                return view('admin.peserta.register.welcome', [
                    'step' => $step,
                    'categories' => $categories,
                    'request' => $request,
                    'workshops' => $workshops,
                    'payload' => $payload,
                ]);
            } else {
                $tick = Ticket::where('id', $request->ticket_id);
                $ticket = $tick->first();

                $payload['ticket'] = $ticket;
                $payload['workshops'] = json_decode($request->workshops);

                return redirect()->route('admin.peserta.register', [
                    'step' => "konfirmasi",
                    'p' => base64_encode(json_encode($payload)),
                ]);
            }
        }

        if ($step == "detail") {
            if ($request->method() == "GET") {
                return view('admin.peserta.register.detail', [
                    'step' => $step,
                    'payload' => $payload,
                    'request' => $request,
                ]);
            } else {
                $email = $request->email;
                $nik = $request->nik;

                $userByEmail = User::where('email', $email)->with('transaction')->first();
                if ($userByEmail && $userByEmail->transaction && !in_array($userByEmail->transaction->payment_status, ['CANCELLED', 'EXPIRED'])) {
                    return redirect()->back()->withErrors([
                        'email.unique' => "Alamat email telah digunakan. Mohon gunakan yang lain",
                    ]);
                }

                $userByNik = User::where('nik', $nik)->with('transaction')->first();
                if ($userByNik && $userByNik->transaction && !in_array($userByNik->transaction->payment_status, ['CANCELLED', 'EXPIRED'])) {
                    return redirect()->back()->withErrors([
                        'nik.unique' => "NIK telah digunakan.",
                    ]);
                }

                $payload['nik'] = $request->nik;
                $payload['name'] = $request->name;
                $payload['email'] = $request->email;
                $payload['whatsapp'] = $request->whatsapp;
                $payload['instansi'] = $request->instansi;
                $payload['category'] = $request->category;

                return redirect()->route('admin.peserta.register', [
                    'step' => "welcome",
                    'p' => base64_encode(json_encode($payload)),
                ]);
            }
        }

        if ($step == "konfirmasi") {
            if ($request->method() == "GET") {
                return view('admin.peserta.register.confirm', [
                    'step' => $step,
                    'payload' => $payload,
                    'request' => $request,
                ]);
            } else {
                $ticketID = $payload['ticket']['id'];
                $freePass = [
                    'Panitia', 'Guest List', 'Undangan'
                ];
                $isFreePass = in_array($payload['category'], $freePass);

                foreach ($payload['workshops'] ?? [] as $ws) {
                    $work = Workshop::where('id', $ws['id']);
                    $workshop = $work->first();

                    $work->update([
                        'count' => $workshop->count + 1,
                        'quantity' => $workshop->quantity - 1,
                    ]);
                }

                $user = User::firstOrCreate(
                    [
                        'nik' =>  $payload['nik'],
                        'email' =>  $payload['email'],
                        'category' =>  $payload['category'],
                        'instansi' =>  $payload['instansi'],
                    ],
                    [
                        'name' =>  $payload['name'],
                        'whatsapp' =>  $payload['whatsapp'],
                        'category' =>  $payload['category'],
                        'password' => bcrypt("default")
                    ]
                );
                
                $names = explode(" ", $user->name);

                // Create Transaction
                $trx = Transaction::create([
                    'user_id' => $user->id,
                    'ticket_id' => $ticketID,
                    'workshops' => json_encode($payload['workshops']),
                    'payment_status' => $isFreePass ? "PAID" : "PENDING",
                    'payment_amount' => $payload['ticket']['price'],
                    'expired_at' => Carbon::now()->addMinutes((int)env('PAYMENT_EXPIRATION'))->format('Y-m-d H:i:s'),
                ]);

                $orderID = "PIT_" . date('Ymd') . $trx->id;
                $emailDomain = explode("@", $user->email)[1];
                $amount = $payload['ticket']['price'];
                if ($emailDomain == 'pitperabdinasarelc2026.com' ) {
                    $amount = 10000;
                }

                $trx = Transaction::where('id', $trx->id);
                $trxToUpdate = [
                    'invoice_number' => $orderID,
                ];

                if (!$isFreePass) {
                    $doku = new Doku();
                    $payment = $doku->checkout([
                        'invoice_number' => $orderID,
                        'amount' => $amount,
                        'customer' => [
                            'name' => $user->name,
                            'email' => $user->email
                        ]
                    ]);
                    $payment['order_id'] = $orderID;
                    $trxToUpdate['payment_payload'] = json_encode($payment);
                }

                $trx->update($trxToUpdate);

                $trx = $trx->with(['ticket', 'user'])
                ->first();

                $payload['transaction'] = $trx;

                Ticket::where('id', $ticketID)->decrement('quantity');

                // DO NOTIF
                if (!isset($payload['disable_notif'])) {
                    $payload['disable_notif'] = 0;
                }
                
                if (env('DO_BROADCAST') == 1 && $payload['disable_notif'] != 1) {
                    if ($isFreePass) {
                        // Create a pdf invoice first based on `$trx` data, then attach in the `PaymentConfirmed` mailable
                        $pdf = Pdf::loadView('pdf.invoice', [
                            'trx' => $trx,
                        ]);
                        $pdfData = $pdf->output();

                        Mail::to($user->email)->send(new PaymentConfirmed([
                            'trx' => $trx,
                            'pdfData' => $pdfData,
                        ]));

                        return redirect()->route('admin.peserta.register', [
                            'step' => "done",
                            'p' => base64_encode(json_encode($payload)),
                        ]);
                    } else {
                        Mail::to($user->email)->send(new MailOrderCreated([
                            'user' => $user,
                            'trx' => $trx,
                        ]));

                        return redirect(
                            $payment['response']['payment']['url']
                        );
                    }
                }
            }
        }

        if ($step == "done") {
            $mailDomain = explode("@", $payload['email'])[1];

            return view('admin.peserta.register.done', [
                'payload' => $payload,
                'mailDomain' => $mailDomain,
                'step' => $step,
            ]);
        }
    }
}
