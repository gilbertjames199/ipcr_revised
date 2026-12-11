<?php

namespace App\Http\Controllers;

use App\Models\Daily_Accomplishment;
use App\Models\DailyAccomplishmentMonth;
use App\Models\DivisionOutput;
use App\Models\DpcrTarget;
use App\Models\HospitalTarget;
use App\Models\Ipcr_Semestral;
use App\Models\IpcrTarget;
use App\Models\MonthlyAccomplishment;
use App\Models\UserEmployees;
use App\Models\MonthlyTarget;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MonthlyTargetController extends Controller
{
    public function semestral_monthly(Request $request)
    {
        $id = auth()->user()->username;
        $emp = auth()->user()->userEmployee;
        $emp_code = $emp->empl_id;
        // dd($request);
        // dd("semestral monthly");
        $sem_data = Ipcr_Semestral::with([
            'monthly_accomplishment',
            'monthly_accomplishment.deadline',
            'monthly_accomplishment.returnRemarks',
            'probationaryTemporaryEmployee'
        ])
            ->where('employee_code', $emp_code)
            ->where('status', '2')
            ->where('year', '>', '2024')
            ->orderBy('year', 'asc')
            ->orderBy('sem', 'asc')
            ->get();
        // dd($sem_data);
        $deadlines = DailyAccomplishmentMonth::get()
            ->keyBy(fn($d) => "{$d->year}-{$d->month}");
        foreach ($sem_data as $sem) {
            foreach ($sem->monthly_accomplishment as $monthly) {
                $monthly->deadline = optional(
                    $deadlines->get("{$monthly->year}-{$monthly->month}")
                )->deadline;
            }
        }
        // dd($sem_data->pluck('probationaryTemporaryEmployee'), DB::connection()->getDatabaseName());
        $source = "direct";

        $div = "";
        if ($emp->Division) {
            $div = $emp->Division->division_name1;
        }
        // dd($sem_data);
        foreach ($sem_data as $sem) {
            if ($sem->prob_type == 's') {
                $this->ensureSixMonths($sem);
            }
        }
        // dd($sem_data);
        return inertia('IPCR/AccomplishmentRevised/Index', [
            "id" => $id,
            "sem_data" => $sem_data,
            "division" => $div,
            "emp" => $emp,
            "source" => $source,
        ]);
    }
    public function ensureSixMonths($ipcrSemestral)
    {
        $year = $ipcrSemestral->year;
        // Define expected months based on semester
        $expectedMonths = ($ipcrSemestral->sem == 1)
            ? ['1', '2', '3', '4', '5', '6']
            : ['7', '8', '9', '10', '11', '12'];

        // Get existing months for this semestral
        $existingMonths = $ipcrSemestral->monthly_accomplishment
            ->pluck('month')
            ->map(fn($m) => (string)$m)
            ->toArray();

        // Find which months are missing
        $missingMonths = array_diff($expectedMonths, $existingMonths);

        // dd($missingMonths);
        // If all 6 exist, do nothing
        if (count($missingMonths) === 0) {
            return;
        }

        // Create only the missing months
        foreach ($missingMonths as $month) {
            MonthlyAccomplishment::create([
                'ipcr_semestral_id' => $ipcrSemestral->id,
                'month'             => $month,
                'year'              => $year,
                'status'            => '-1',
            ]);
        }
    }
    public function getMonthlyRating(Request $request, $emp_code, $sem_id, $month, $year)
    {

        // $user_employees = UserEmployees::where('empl_id', $emp_code)->first();
        // dd($emp_code);
        // dd($is_div_head);
        //GET IPCR TARGETS GIVEN THE SEM ID
        $ipcr_sem = Ipcr_Semestral::with(['probationaryTemporaryEmployee'])
            ->where('id', $sem_id)
            ->first();
        $is_div_head = $ipcr_sem->pcr_type ? $ipcr_sem->pcr_type : employee_division_head($emp_code);
        // dd($ipcr_sem);
        $month_index = $month;
        if (!$ipcr_sem) {
            $div_head = optional($ipcr_sem)->pcr_type;
            if ($div_head != NULL || $div_head != "") {
                $is_div_head = $div_head;
            }
        } else {
            // dd("diri");
            // dd($ipcr_sem);
            if ($ipcr_sem->prob_type != "s") {
                $prob_tempo_emp = $ipcr_sem->probationaryTemporaryEmployee;
                // dd($prob_tempo_emp);
                if ($prob_tempo_emp) {
                    $date_from_prob = $prob_tempo_emp->date_from;
                    if (is_string($date_from_prob)) {
                        $date_from_prob = json_decode($date_from_prob, true);
                        // dd($date_from_prob, $month);
                        $month = Carbon::parse($date_from_prob[intval($month) - 1])->month;
                        $month_index = collect($date_from_prob)->search(function ($date) use ($month) {
                            return Carbon::parse($date)->month == (int) $month;
                        });
                        // dd($month);
                    }
                    // dd($date_from_prob, $prob_tempo_emp);
                }
            }
        }
        // dd($month, $is_div_head);
        // dd($is_div_head);
        // dd($ipcr_sem);
        // dd($this->getIPCRForViewing($emp_code, $sem_id, $month, $year, $ipcr_sem));
        // dd("ipcr_sem: ".$ipcr_sem);
        // dd($month, $month_index);
        return $is_div_head == "emp" ? $this->getIPCRForViewing($emp_code, $sem_id, $month, $year, $ipcr_sem, $month_index) : ($is_div_head == "div" ?
            $this->getDPCRForViewing($emp_code, $sem_id, $month, $year, $ipcr_sem, $month_index) :
            $this->getHPCRForViewing($emp_code, $sem_id, $month, $year, $is_div_head, $ipcr_sem, $month_index));
    }

    public function getMonthlyRatingOnly(Request $request, $emp_code, $sem_id, $month, $year)
    {
        $ipcr_sem = Ipcr_Semestral::with(['probationaryTemporaryEmployee'])
            ->where('id', $sem_id)
            ->first();
        $is_div_head = $ipcr_sem->pcr_type ? $ipcr_sem->pcr_type : employee_division_head($emp_code);
        // dd($ipcr_sem);
        $month_index = $month;
        $monthly_targets = MonthlyTarget::where('sem_id', $sem_id)
            ->where('month', $month)
            ->get()
            ->map(function ($item) {
                // dd($item);
                return [
                    "monthly_rating_id" => $item->id,
                    "q1" => $item->q1,
                    "q2" => $item->q2,
                    "q3" => $item->q3,
                    "e1" => $item->e1,
                    "e2" => $item->e2,
                    "e3" => $item->e3,
                    "t1" => $item->t1,
                ];
            });
        return $monthly_targets;
    }
    protected function getIPCRForViewing($emp_code, $sem_id, $month, $year, $ipcr_sem, $month_index)
    {
        $month_as_is = $month;
        // dd($month_as_is);
        // dd($ipcr_sem);
        // dd($month);
        if (intval($month) > 6) {
            $month = intval($month) - 6;
        }

        if ($ipcr_sem) {
            // dd($ipcr_sem);
            if ($ipcr_sem->prob_type != "s") {
                $month_search = $month_as_is;
            } else {
                $month_search = $month;
                // dd($month_search);
            }
        }
        // dd($month);
        // if(!$this->checkIfMonthlyTargetExists($sem_id, $month, $year, $emp_code)){
        //     $this->generateIPCRMonthlyTarget($sem_id, $month_as_is, $year, $emp_code);
        // }

        // dd($month_search, $month_as_is, $month, $ipcr_sem);
        //         dd([
        //     'connection' => config('database.default'),
        //     'driver'     => config('database.connections.' . config('database.default') . '.driver'),
        //     'host_ip'    => config('database.connections.' . config('database.default') . '.host'),
        //     'port'       => config('database.connections.' . config('database.default') . '.port'),
        //     'database'   => config('database.connections.' . config('database.default') . '.database'),
        //     'username'   => config('database.connections.' . config('database.default') . '.username'),
        // ]);


        // dd($month,"Year: ", $year, $sem_id, $emp_code);
        // dd($month_search, $month_as_is, $month, $ipcr_sem);
        // dd($month_search);
        $ipcr_data =
            IpcrTarget::with([
                'individualOutput',
                'monthlyTargets'
                => function ($query) use ($month_search, $year, $sem_id) {
                    // dd($month_search, $year, $sem_id);
                    $query->where('month', $month_search)
                        ->where('year', $year)
                        ->where('sem_id', $sem_id);
                },
                'monthlyTargets.dailyAccomplishments',
                'ipcr_Semestral',
                'ipcr_Semestral.dailyAccomplishments',
                'ipcr_Semestral.probationaryTemporaryEmployee',
                'ipcr_Semestral.siblingSemestrals.dailyAccomplishments'
            ])
            ->where('ipcr_semestral_id', $sem_id)
            ->where('employee_code', $emp_code)
            ->whereHas('monthlyTargets', function ($query) use ($month_search, $year, $sem_id) {
                $query->where('month', $month_search)
                    ->where('year', $year)
                    ->where('sem_id', $sem_id);
            })
            ->orderBy('ipcr_type', 'ASC')
            ->get()
            ->map(function ($item) use ($month_as_is, $month, $year, $emp_code, $month_index) {
                $daily = [];
                // dd($item);
                // dd($item->ipcr_semestral_id);
                $ipcr_semestral = $item->ipcr_Semestral;
                $sem_id = $item->ipcr_semestral_id;
                $ipcr_semestral = $item->ipcr_Semestral;
                $prob_tempo = optional($ipcr_semestral)->probationaryTemporaryEmployee;
                $ifo = $item->individualOutput;
                if ($item->monthlyTargets) {
                    $daily = $item->monthlyTargets->flatMap(function ($monthly_item) use ($ifo, $sem_id) {
                        // Ensure dailyAccomplishments is a collection before calling map()
                        // return $monthly_item->dailyAccomplishments ? $monthly_item->dailyAccomplishments->sortBy('date')->map(function ($daily_item) use ($ifo) {
                        //     return [
                        //         "individual_output" => $ifo->individual_output,
                        //         "description" => $daily_item->description,
                        //         "date" => $daily_item->date
                        //     ];
                        // }) : collect();
                        return $monthly_item->dailyAccomplishments
                            ? $monthly_item->dailyAccomplishments
                            ->where('sem_id', $sem_id) // filter by sem_id
                            ->sortBy('date')
                            ->map(function ($daily_item) use ($ifo) {
                                return [
                                    "individual_output" => $ifo ? $ifo->individual_output : "",
                                    "description" => $daily_item->description,
                                    "date" => $daily_item->date
                                ];
                            })
                            : collect();
                    });
                }
                $cnt = count($daily);

                if ($cnt < 1) {
                    // dd($item->ipcr_Semestral);
                    // dd($prob_tempo, $sem_id);


                    // dd($date_from_array, $date_to_array);
                    if (optional($ipcr_semestral)->prob_type == 's') {

                        // $daily = Daily_Accomplishment::where('sem_id', $item->ipcr_semestral_id)
                        //         ->whereMonth('date', $month_as_is)
                        //         ->whereYear('date', $year)
                        //         ->where('emp_code', $emp_code)
                        //         ->where('individual_final_output_id', $ifo->id)
                        //         ->get()
                        //         ->map(function($item)use ($ifo) {
                        //             return [
                        //                 "individual_output" => optional($ifo)->individual_output,
                        //                 "description" => $item->description,
                        //                 "date" => $item->date
                        //             ];
                        //         });
                        $daily = $item->ipcr_Semestral->dailyAccomplishments()
                            ->where('sem_id', $item->ipcr_semestral_id)
                            ->whereMonth('date', $month_as_is)
                            ->whereYear('date', $year)
                            ->where('emp_code', $emp_code)
                            ->where('individual_final_output_id', $ifo->id)
                            ->get()
                            ->map(function ($accomplishment) use ($ifo) {
                                return [
                                    "individual_output" => optional($ifo)->individual_output,
                                    "description" => $accomplishment->description,
                                    "date" => $accomplishment->date
                                ];
                            });
                        // dd($item,
                        //         $daily->orderBy('date'),
                        //     $item->ipcr_Semestral->dailyAccomplishments,
                        //     $daily);
                    } else {
                        $date_from_array = json_decode($prob_tempo->date_from, true) ?? [];
                        $date_to_array   = json_decode($prob_tempo->date_to, true) ?? [];
                        // dd($month_as_is, $month);
                        // $month_index = $month_index-1;
                        // if($month_index<0){
                        //     $month_index=0;
                        // }
                        // dd($month_index);
                        $date_from = $date_from_array[intval($month_index)];
                        $date_to = $date_to_array[intval($month_index)];
                        $sems = $ipcr_semestral->siblingSemestrals;
                        // dd($sems);
                        // dd($sems->pluck('id'));
                        // $daily = Daily_Accomplishment::whereIn('sem_id', $sems->pluck('id'))
                        //     ->whereBetween('date', [$date_from, $date_to])
                        //     ->where('emp_code', $emp_code)
                        //     ->where('individual_final_output_id', $ifo->id)
                        //     ->get()
                        //     ->map(function ($item) use ($ifo) {
                        //         return [
                        //             "individual_output" => optional($ifo)->individual_output,
                        //             "description" => $item->description,
                        //             "date" => $item->date
                        //         ];
                        //     });

                        $allDailyAccomplishments = collect(optional($item->ipcr_Semestral)->siblingSemestrals)
                            ->flatMap->dailyAccomplishments;
                        $daily = $allDailyAccomplishments
                            ->whereBetween('date', [$date_from, $date_to])
                            ->filter(function ($item) use ($ifo) {
                                return $item->individual_final_output_id == $ifo->id
                                    || $item->idHIPCR == $ifo->id;
                            })
                            ->map(function ($item) use ($ifo) {
                                return [
                                    'individual_output' => optional($ifo)->output,
                                    'description' => $item->description,
                                    'date' => $item->date,
                                ];
                            })
                            ->values();

                        // dd($daily, $dailyS);
                    }
                }
                // $mt = isset($item->monthlyTargets[0]) ? $item->monthlyTargets[0] : null;
                // if (!isset($item->monthlyTargets[0])) {
                //     dd($year, $month, $item);
                // }
                // dd(count($daily));
                $cnt = count($daily);
                return [
                    "type" => $item->ipcr_type,
                    "ipcr_type" => $item->ipcr_type,
                    "sem_id" => $item->ipcr_semestral_id,
                    "idifo" => $item->individual_final_output_id,
                    "individual_output" => $item->individualOutput ? $item->individualOutput->individual_output : "",
                    "output" => $item->individualOutput ? $item->individualOutput->individual_output : "",
                    "performance_measure" => $item->individualOutput ? $item->individualOutput->performance_measure : "",
                    "prescribed_period" => $item->individualOutput ? $item->individualOutput->prescribed_period : "",
                    "quality1" => $item->individualOutput ? $item->individualOutput->quality1 : "",
                    "quality2" => $item->individualOutput ? $item->individualOutput->quality2 : "",
                    "quality3" => $item->individualOutput ? $item->individualOutput->quality3 : "",
                    "efficiency1" => $item->individualOutput ? $item->individualOutput->efficiency1 : "",
                    "efficiency2" => $item->individualOutput ? $item->individualOutput->efficiency2 : "",
                    "efficiency3" => $item->individualOutput ? $item->individualOutput->efficiency3 : "",
                    "timeliness" => $item->individualOutput ? $item->individualOutput->timeliness : "",
                    // "monthly_rating_id" => $mt ? $mt->id : "",
                    // "q1" => $mt && isset($mt->q1) ? floatval($mt->q1) : 0,
                    // "q2" => $mt && isset($mt->q2) ? floatval($mt->q2) : 0,
                    // "q3" => $mt && isset($mt->q3) ? floatval($mt->q3) : 0,
                    // "e1" => $mt && isset($mt->e1) ? floatval($mt->e1) : 0,
                    // "e2" => $mt && isset($mt->e2) ? floatval($mt->e2) : 0,
                    // "e3" => $mt && isset($mt->e3) ? floatval($mt->e3) : 0,
                    // "t1" => $mt && isset($mt->t1) ? floatval($mt->t1) : 0,
                    // "time" => $mt && isset($mt->t1) ? floatval($mt->t1) : 0, // using t1 for "time"
                    "monthly_rating_id" => $item->monthlyTargets ? $item->monthlyTargets[0]->id : "",
                    "q1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q1 ? floatval($item->monthlyTargets[0]->q1) : 0) : "0",
                    "q2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q2 ? floatval($item->monthlyTargets[0]->q2) : 0) : "0",
                    "q3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q3 ? floatval($item->monthlyTargets[0]->q3) : 0) : "0",
                    "e1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e1 ? floatval($item->monthlyTargets[0]->e1) : 0) : "0",
                    "e2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e2 ? floatval($item->monthlyTargets[0]->e2) : 0) : "0",
                    "e3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e3 ? floatval($item->monthlyTargets[0]->e3) : 0) : "0",
                    "t1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
                    "time" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
                    "visible" => intval($cnt) > 0 ? true : false,
                    "daily" => $daily,
                    "count_daily" => $cnt
                ];
            });
        return $ipcr_data;
        // $dpcr_data = $this->getDPCRHere($emp_code, $sem_id, $month, $year);
        // return $ipcr_data;
        // if(count($dpcr_data)<=0){
        //     return $ipcr_data;
        // }
        // return $ipcr_data->concat($dpcr_data);
        // ->concat($dpcr_data);
    }
    // protected function getIPCRForVIewingComments(){
    // dd($emp_code, $sem_id, $month, $year);
    // dd($month, $sem_id, $emp_code, $year);
    // $targ = IpcrTarget::with([
    //     'individualOutput',
    //     // 'monthlyTargets' => function ($query) use ($month, $year) {
    //     //     $query->where('month', $month)
    //     //         ->where('year', $year);
    //     // },
    //     // 'monthlyTargets.dailyAccomplishments'
    // ])->where('ipcr_semestral_id', $sem_id)
    //     ->where('employee_code', $emp_code)
    //     // ->whereHas('monthlyTargets', function ($query) use ($month, $year) {
    //     //     $query->where('month', $month)
    //     //         ->where('year', $year);
    //     // })
    //     ->get();
    // dd(IpcrTarget::where('ipcr_semestral_id', $sem_id)
    //     ->get(),$emp_code, $sem_id, $month, $year);
    // dd($targ,$emp_code, $sem_id, $month, $year);

    // dd(IpcrTarget::with([
    //         'individualOutput',
    //         'monthlyTargets'
    //         => function ($query) use ($month, $year) {
    //             $query->where('month', $month)
    //                 ->where('year', $year);
    //         },
    //         'monthlyTargets.dailyAccomplishments'
    //     ])
    //     ->where('ipcr_semestral_id', $sem_id)
    //     ->where('employee_code', $emp_code)
    //     ->whereHas('monthlyTargets', function ($query) use ($month, $year) {
    //         $query->where('month', $month)
    //             ->where('year', $year);
    //     })
    //     ->orderBy('ipcr_type', 'ASC')
    //     ->get()
    //     ->map(function ($item) use ($month, $year) {
    //         $daily = [];
    //         // dd($item->ipcr_semestral_id);
    //         $sem_id = $item->ipcr_semestral_id;
    //         $ifo = $item->individualOutput;
    //         if ($item->monthlyTargets) {
    //             $daily = $item->monthlyTargets->flatMap(function ($monthly_item) use ($ifo, $sem_id) {
    //                 // Ensure dailyAccomplishments is a collection before calling map()
    //                 // return $monthly_item->dailyAccomplishments ? $monthly_item->dailyAccomplishments->sortBy('date')->map(function ($daily_item) use ($ifo) {
    //                 //     return [
    //                 //         "individual_output" => $ifo->individual_output,
    //                 //         "description" => $daily_item->description,
    //                 //         "date" => $daily_item->date
    //                 //     ];
    //                 // }) : collect();
    //                 return $monthly_item->dailyAccomplishments
    //                     ? $monthly_item->dailyAccomplishments
    //                     ->where('sem_id', $sem_id) // filter by sem_id
    //                     ->sortBy('date')
    //                     ->map(function ($daily_item) use ($ifo) {
    //                         return [
    //                             "individual_output" => $ifo ? $ifo->individual_output : "",
    //                             "description" => $daily_item->description,
    //                             "date" => $daily_item->date
    //                         ];
    //                     })
    //                     : collect();
    //             });
    //         }
    //         $cnt = count($daily);
    //         // $mt = isset($item->monthlyTargets[0]) ? $item->monthlyTargets[0] : null;
    //         // if (!isset($item->monthlyTargets[0])) {
    //         //     dd($year, $month, $item);
    //         // }
    //         // dd(count($daily));
    //         return [
    //             "type" => $item->ipcr_type,
    //             "ipcr_type" => $item->ipcr_type,
    //             "sem_id" => $item->ipcr_semestral_id,
    //             "idifo" => $item->individual_final_output_id,
    //             "individual_output" => $item->individualOutput ? $item->individualOutput->individual_output : "",
    //             "output" => $item->individualOutput ? $item->individualOutput->individual_output : "",
    //             "performance_measure" => $item->individualOutput ? $item->individualOutput->performance_measure : "",
    //             "prescribed_period" => $item->individualOutput ? $item->individualOutput->prescribed_period : "",
    //             "quality1" => $item->individualOutput ? $item->individualOutput->quality1 : "",
    //             "quality2" => $item->individualOutput ? $item->individualOutput->quality2 : "",
    //             "quality3" => $item->individualOutput ? $item->individualOutput->quality3 : "",
    //             "efficiency1" => $item->individualOutput ? $item->individualOutput->efficiency1 : "",
    //             "efficiency2" => $item->individualOutput ? $item->individualOutput->efficiency2 : "",
    //             "efficiency3" => $item->individualOutput ? $item->individualOutput->efficiency3 : "",
    //             "timeliness" => $item->individualOutput ? $item->individualOutput->timeliness : "",
    //             // "monthly_rating_id" => $mt ? $mt->id : "",
    //             // "q1" => $mt && isset($mt->q1) ? floatval($mt->q1) : 0,
    //             // "q2" => $mt && isset($mt->q2) ? floatval($mt->q2) : 0,
    //             // "q3" => $mt && isset($mt->q3) ? floatval($mt->q3) : 0,
    //             // "e1" => $mt && isset($mt->e1) ? floatval($mt->e1) : 0,
    //             // "e2" => $mt && isset($mt->e2) ? floatval($mt->e2) : 0,
    //             // "e3" => $mt && isset($mt->e3) ? floatval($mt->e3) : 0,
    //             // "t1" => $mt && isset($mt->t1) ? floatval($mt->t1) : 0,
    //             // "time" => $mt && isset($mt->t1) ? floatval($mt->t1) : 0, // using t1 for "time"
    //             "monthly_rating_id" => $item->monthlyTargets ? $item->monthlyTargets[0]->id : "",
    //             "q1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q1 ? floatval($item->monthlyTargets[0]->q1) : 0) : "0",
    //             "q2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q2 ? floatval($item->monthlyTargets[0]->q2) : 0) : "0",
    //             "q3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q3 ? floatval($item->monthlyTargets[0]->q3) : 0) : "0",
    //             "e1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e1 ? floatval($item->monthlyTargets[0]->e1) : 0) : "0",
    //             "e2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e2 ? floatval($item->monthlyTargets[0]->e2) : 0) : "0",
    //             "e3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e3 ? floatval($item->monthlyTargets[0]->e3) : 0) : "0",
    //             "t1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
    //             "time" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
    //             "visible" => intval($cnt) > 0 ? true : false,
    //             "daily" => $daily,
    //             "count_daily" => $cnt
    //         ];
    //     }),$emp_code, $sem_id, $month, $year);
    // }
    protected function generateIPCRMonthlyTarget($sem_id, $month, $year, $emp_code)
    {
        // dd("targets");
        // 🔎 Check if monthly target already exists
        // dd($month);
        $ipcr_targets = IpcrTarget::where('ipcr_semestral_id', $sem_id)
            ->where('employee_code', $emp_code)
            ->get();
        // dd($ipcr_targets);
        foreach ($ipcr_targets as $ipcr_target) {

            $exists = MonthlyTarget::where('month', $month)
                ->where('year', $ipcr_target->year)
                ->where('ipcr_target_id', $ipcr_target->id)
                // ->where('dpcr_target_id', $ipcr_target->idDPCR ?? null)
                // ->where('employee_code', $emp_code)
                ->exists();
            // dd($exists, $month, $ipcr_target->year, $ipcr_target->id, $ipcr_target->idDPCR ?? null);
            // ⛔ Skip if already exists
            if ($exists) {
                continue;
            }
            // Generate a unique slug
            do {
                $slug = $month . '-' . $ipcr_target->year . '-' . Str::random(6);
            } while (MonthlyTarget::where('slug', $slug)->exists());

            // Create the monthly target
            MonthlyTarget::create([
                'month'             => $month,
                'year'              => $ipcr_target->year,
                'ipcr_target_id'    => $ipcr_target->id,
                'dpcr_target_id'    => $ipcr_target->idDPCR ?? null,
                'hospital_target_id' => null,
                'idHIPCR'           => null,
                'idHSPCR'           => null,
                'idHDPCR'           => null,
                'idHPCR'            => null,
                'is_hospital'       => 0,
                'sem_id'            => $ipcr_target->ipcr_semestral_id,
                'slug'              => $slug,
                'type'              => 'ipcr',
                'status'            => $ipcr_target->status ?? 1,
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }
        // return  $ipr_target;
    }
    protected function getDPCRForViewing($emp_code, $sem_id, $month, $year, $ipcr_sem, $month_index)
    {
        // dd($month);
        // $month_as_is=$month;
        // if (intval($month) > 6) {
        //     $month = intval($month) - 6;
        // }
        $is_hybrid = $ipcr_sem->is_hybrid ? $ipcr_sem->is_hybrid : "0";
        $monthCopy = (int) $month;
        // dd($month,"1");
        $dpcr = $this->getDPCRHere($emp_code, $sem_id, $monthCopy, $year);
        // dd($ipcr_sem);
        // dd($is_hybrid);
        // dd($ipcr_sem);
        if ($is_hybrid == "1") {
            // $emp_code, $sem_id, $month, $year, $month_index
            $ipcr = $this->getIPCRForViewing($emp_code, $sem_id, $monthCopy, $year, $ipcr_sem, $month_index);
            $hdpcr = $this->getHospitalDPCRData($emp_code, $sem_id, $monthCopy, $year, $month_index);
            // dd($ipcr);
            return $dpcr->concat($hdpcr)->concat($ipcr);
        } else {
            // dd($ipcr_sem);
            return $dpcr;
        }
    }
    protected function getDPCRHere($emp_code, $sem_id, $month_3, $year)
    {
        $month = $month_3;
        // dd($month);
        $month_as_is = $month;
        // dd($month_as_is);
        if (intval($month) > 6) {
            $month = intval($month) - 6;
        }
        // dd($month_as_is);
        $sem = Ipcr_Semestral::where('id', $sem_id)->first();
        $sem1 = $sem->sem;
        // dd($sem1);
        if ($sem1 > 1) {
            // dd("greater than 1");
            if ($month_as_is <= 6) {
                $month_as_is = $month_as_is + 6;
                // dd($month_as_is);
            }
        }
        // dd(DpcrTarget::with([
        //         'divisionOutput',
        //         'monthlyTargets'
        //         => function ($query) use ($month, $year) {
        //             $query->where('month', $month)
        //                 ->where('year', $year);
        //         },
        //         'monthlyTargets.dailyAccomplishments'
        //         => function($query)use($month_as_is, $year){
        //             $query->whereMonth('date', $month_as_is)
        //                 ->whereYear('date', $year);
        //         }
        //     ])
        //     ->where('ipcr_semestral_id', $sem_id)
        //     ->where('employee_code', $emp_code)
        //     ->whereHas('monthlyTargets', function ($query) use ($month, $year) {
        //         $query->where('month', $month)
        //             ->where('year', $year);
        //     })
        //     ->orderBy('dpcr_type', 'ASC')
        //     ->get(), $month_as_is, $year, $month, $sem_id);
        // dd()
        // dd($month);
        return
            DpcrTarget::with([
                'divisionOutput' => function ($query) {
                    $query->withTrashed(); // include deleted + non-deleted
                },
                'monthlyTargets' => function ($query) use ($month, $year, $sem_id) {
                    $query->where('month', $month)
                        ->where('year', $year)
                        ->where('sem_id', $sem_id);
                },
                'monthlyTargets.dailyAccomplishments' => function ($query) use ($month_as_is, $year) {
                    $query->whereMonth('date', $month_as_is)
                        ->whereYear('date', $year);
                },
                'ipcr_Semestral',
                'ipcr_Semestral.probationaryTemporaryEmployee',
                'ipcr_Semestral.siblingSemestrals'
            ])
            ->where('ipcr_semestral_id', $sem_id)
            ->where('employee_code', $emp_code)
            ->whereHas('monthlyTargets', function ($query) use ($month, $year, $sem_id) {
                $query->where('month', $month)
                    ->where('year', $year)
                    ->where('sem_id', $sem_id);
            })
            ->orderBy('dpcr_type', 'ASC')
            ->get()
            ->map(function ($item) use ($month, $year, $month_as_is, $emp_code) {
                $daily = [];
                // dd($item);
                $ipcr_semestral = $item->ipcr_Semestral;
                $ifo = $item->divisionOutput;
                // dd($ifo);
                // if($item->idDPCR=='2027'){
                //     dd($item, DivisionOutput::where('id', $item->idDPCR)->first(), $ifo);
                // }
                if ($item->monthlyTargets) {
                    $daily = $item->monthlyTargets->flatMap(function ($monthly_item) use ($ifo) {
                        // Ensure dailyAccomplishments is a collection before calling map()
                        return $monthly_item->dailyAccomplishments ? $monthly_item->dailyAccomplishments->sortBy('date')->map(function ($daily_item) use ($ifo) {
                            return [
                                "individual_output" => optional($ifo)->output,
                                "description" => $daily_item->description,
                                "date" => $daily_item->date
                            ];
                        }) : collect();
                    });
                }
                $cnt = count($daily);
                $prob_tempo = optional($ipcr_semestral)->probationaryTemporaryEmployee;
                // dd($cnt);
                if ($cnt < 1) {



                    if (optional($ipcr_semestral)->prob_type == 's') {

                        $daily = Daily_Accomplishment::where('sem_id', $item->ipcr_semestral_id)
                            ->whereMonth('date', $month_as_is)
                            ->whereYear('date', $year)
                            ->where('emp_code', $emp_code)
                            ->where('idDPCR', $item->idDPCR)
                            // ->when(optional($ifo)->id, function($query) use ($ifo){
                            //     $query->where('idDPCR', $ifo->id);
                            // })
                            // ->where('idDPCR', $ifo->id)
                            ->get()
                            ->map(function ($item) use ($ifo) {
                                return [
                                    "individual_output" => optional($ifo)->output,
                                    "description" => $item->description,
                                    "date" => $item->date
                                ];
                            });
                    } else {
                        // dd($month_as_is);
                        $date_from_array = json_decode($prob_tempo->date_from, true) ?? [];
                        $date_to_array   = json_decode($prob_tempo->date_to, true) ?? [];
                        $month_index = $month_as_is - 1;
                        // dd($month_index);
                        $date_from = $date_from_array[$month_index];
                        $date_to = $date_to_array[$month_index];
                        $sems = $ipcr_semestral->siblingSemestrals;
                        // dd($sems->pluck('id'));
                        $daily = Daily_Accomplishment::whereIn('sem_id', $sems->pluck('id'))
                            ->whereBetween('date', [$date_from, $date_to])
                            ->where('emp_code', $emp_code)
                            ->where('idDPCR', $item->idDPCR)
                            // ->when(optional($ifo)->id, function($query) use ($ifo){
                            //     $query->where('idDPCR', $ifo->id);
                            // })
                            // ->where('idDPCR', $ifo->id)
                            ->get()
                            ->map(function ($item) use ($ifo) {
                                return [
                                    "individual_output" => optional($ifo)->output,
                                    "description" => $item->description,
                                    "date" => $item->date
                                ];
                            });
                    }

                    // dd($daily, $ifo->id, $item->ipcr_semestral_id, $month_as_is, $year, $emp_code);
                    // if(intval($item->id)==2109){
                    //     dd($daily, $month_as_is, $item, $ifo);
                    // }
                }
                // dd(count($daily));
                $cnt = count($daily);
                return [
                    "type" => $item->dpcr_type,
                    "ipcr_type" => $item->ipcr_type,
                    "sem_id" => $item->ipcr_semestral_id,
                    "idifo" => $item->idDPCR,
                    "individual_output" => $item->divisionOutput ? $item->divisionOutput->output : "",
                    "output" => $item->divisionOutput ? $item->divisionOutput->output : "",
                    "performance_measure" => $item->divisionOutput ? $item->divisionOutput->performance_measure : "",
                    "prescribed_period " => $item->divisionOutput ? $item->divisionOutput->prescribed_period : " ",
                    "quality1" => $item->divisionOutput ? $item->divisionOutput->quality1 : "",
                    "quality2" => $item->divisionOutput ? $item->divisionOutput->quality2 : "",
                    "quality3" => $item->divisionOutput ? $item->divisionOutput->quality3 : "",
                    "efficiency1" => $item->divisionOutput ? $item->divisionOutput->efficiency1 : "",
                    "efficiency2" => $item->divisionOutput ? $item->divisionOutput->efficiency2 : "",
                    "efficiency3" => $item->divisionOutput ? $item->divisionOutput->efficiency3 : "",
                    "timeliness" => $item->divisionOutput ? $item->divisionOutput->timeliness : "",
                    "monthly_rating_id" => $item->monthlyTargets ? $item->monthlyTargets[0]->id : "",
                    "q1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q1 ? floatval($item->monthlyTargets[0]->q1) : 0) : "0",
                    "q2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q2 ? floatval($item->monthlyTargets[0]->q2) : 0) : "0",
                    "q3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q3 ? floatval($item->monthlyTargets[0]->q3) : 0) : "0",
                    "e1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e1 ? floatval($item->monthlyTargets[0]->e1) : 0) : "0",
                    "e2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e2 ? floatval($item->monthlyTargets[0]->e2) : 0) : "0",
                    "e3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e3 ? floatval($item->monthlyTargets[0]->e3) : 0) : "0",
                    "t1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
                    "time" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
                    "visible" => intval($cnt) > 0 ? true : false,
                    "daily" => $daily,
                    "count_daily" => $cnt
                ];
            });
    }
    protected function getHPCRForViewing($emp_code, $sem_id, $month, $year, $emp_type, $ipcr_sem, $month_index)
    {
        if (intval($month) > 6 && $ipcr_sem->sem == 's') {
            $month = intval($month) - 6;
        }
        // dd($month_index);
        // dd($month, $month_index, $ipcr_sem);
        // dd($emp_type, "diri");
        // dd("getHPCRForViewing: ".$sem_id);
        if ($emp_type == "hos") {
            return $this->getHospitalData($emp_code, $sem_id, $month, $year, $month_index);
        } else if ($emp_type == "hdiv") {
            $hos = $this->getHospitalData($emp_code, $sem_id, $month, $year, $month_index);
            $hdiv = $this->getHospitalDPCRData($emp_code, $sem_id, $month, $year, $month_index);
            // dd($hos, $hdiv);
            return $hdiv->concat($hos);
        } else if ($emp_type == "hsec") {
            return $this->getHospitalSPCRData($emp_code, $sem_id, $month, $year, $month_index);
        } else if ($emp_type == "hemp") {
            $ipcr = $this->getIPCRForViewing($emp_code, $sem_id, $month, $year, $ipcr_sem, $month_index);
            $hipcr = $this->getHospitalIPCRData($emp_code, $sem_id, $month, $year, $month_index, $ipcr_sem);
            // dd($hipcr->pluck('daily'), $ipcr);
            // dd($hipcr, $ipcr);
            return $ipcr->concat($hipcr);
            // return $hipcr;
        }
    }
    protected function getHospitalData($emp_code, $sem_id, $month, $year)
    {
        $month_1 = $month;
        return
            HospitalTarget::with([
                'hpcr',
                'hpcr.programAndProject',
                'hpcr.programAndProject.MFO',
                'ipcr_Semestral',
                'monthlyTargets' => function ($query) use ($month, $year) {
                    $query->where('month', $month)
                        ->where('year', $year);
                },

                'monthlyTargets.dailyAccomplishments',
                'ipcr_Semestral',
                'ipcr_Semestral.probationaryTemporaryEmployee',
                'ipcr_Semestral.siblingSemestrals'
            ])
            ->where('ipcr_semestral_id', $sem_id)
            ->where('employee_code', $emp_code)
            ->whereHas('hpcr')
            ->whereHas('monthlyTargets', function ($query) use ($month, $year) {
                $query->where('month', $month)
                    ->where('year', $year);
            })
            ->orderBy('pcr_type', 'ASC')
            ->get()
            ->map(function ($item) use ($month_1, $emp_code, $year) {
                $daily = [];
                // dd($item);
                $ifo = $item->hpcr;
                if ($item->monthlyTargets) {
                    $daily = $item->monthlyTargets->flatMap(function ($monthly_item) use ($ifo) {
                        // Ensure dailyAccomplishments is a collection before calling map()
                        return $monthly_item->dailyAccomplishments ? $monthly_item->dailyAccomplishments->sortBy('date')->map(function ($daily_item) use ($ifo) {
                            return [
                                "individual_output" => optional($ifo)->output,
                                "description" => $daily_item->description,
                                "date" => $daily_item->date
                            ];
                        }) : collect();
                    });
                }
                $cnt = count($daily);
                // dd(count($daily));
                $ipcr_semestral = $item->ipcr_Semestral;
                $prob_tempo = optional($ipcr_semestral)->probationaryTemporaryEmployee;


                if ($cnt < 1) {
                    // dd($item->ipcr_Semestral);
                    // dd($prob_tempo, $sem_id);
                    $date_from_array = "";
                    $date_to_array = "";

                    if (optional($ipcr_semestral)->prob_type == 's') {
                        $daily = Daily_Accomplishment::where('sem_id', $item->ipcr_semestral_id)
                            ->whereMonth('date', $month_1)
                            ->whereYear('date', $year)
                            ->where('emp_code', $emp_code)
                            ->where('individual_final_output_id', $ifo->id)
                            ->get()
                            ->map(function ($item) use ($ifo) {
                                return [
                                    "individual_output" => optional($ifo)->output,
                                    "description" => $item->description,
                                    "date" => $item->date
                                ];
                            });
                    } else {
                        $date_from_array = json_decode($prob_tempo->date_from, true) ?? [];
                        $date_to_array   = json_decode($prob_tempo->date_to, true) ?? [];
                        // dd($month_as_is);
                        $month_index = $month_1 - 1;
                        // dd($month_index);
                        $date_from = $date_from_array[$month_index];
                        $date_to = $date_to_array[$month_index];
                        $sems = $ipcr_semestral->siblingSemestrals;

                        // dd($date_from, $date_to, $sems->pluck('id'), $emp_code, $ifo);
                        // dd($sems);
                        // dd($sems->pluck('id'));
                        $daily = Daily_Accomplishment::whereIn('sem_id', $sems->pluck('id'))
                            ->whereBetween('date', [$date_from, $date_to])
                            ->where('emp_code', $emp_code)
                            ->where(function ($query) use ($ifo) {
                                $query->where('individual_final_output_id', $ifo->id)
                                    ->OrWHere('idHPCR', $ifo->id);
                            })

                            ->get()
                            ->map(function ($item) use ($ifo) {
                                return [
                                    "individual_output" => optional($ifo)->output,
                                    "description" => $item->description,
                                    "date" => $item->date
                                ];
                            });
                    }
                }
                $cnt = count($daily);
                return [
                    "type" => $item->type,
                    "ipcr_type" => $item->ipcr_type,
                    "sem_id" => $item->ipcr_semestral_id,
                    "idifo" => $item->idHPCR,
                    "individual_output" => $item->divisionOutput ? $item->divisionOutput->output : "",
                    "output" => $item->hpcr ? $item->hpcr->output : "",
                    "performance_measure" => $item->hpcr ? $item->hpcr->performance_measure : "",
                    "prescribed_period" => $item->hpcr ? $item->hpcr->prescribed_period : "",
                    "quality1" => $item->hpcr ? $item->hpcr->quality1 : "",
                    "quality2" => $item->hpcr ? $item->hpcr->quality2 : "",
                    "quality3" => $item->hpcr ? $item->hpcr->quality3 : "",
                    "efficiency1" => $item->hpcr ? $item->hpcr->efficiency1 : "",
                    "efficiency2" => $item->hpcr ? $item->hpcr->efficiency2 : "",
                    "efficiency3" => $item->hpcr ? $item->hpcr->efficiency3 : "",
                    "timeliness" => $item->hpcr ? $item->hpcr->timeliness : "",
                    "monthly_rating_id" => $item->monthlyTargets ? $item->monthlyTargets[0]->id : "",
                    "q1" => $item->monthlyTargets ? $item->monthlyTargets[0]->q1 : "",
                    "q2" => $item->monthlyTargets ? $item->monthlyTargets[0]->q2 : "",
                    "q3" => $item->monthlyTargets ? $item->monthlyTargets[0]->q3 : "",
                    "e1" => $item->monthlyTargets ? $item->monthlyTargets[0]->e1 : "",
                    "e2" => $item->monthlyTargets ? $item->monthlyTargets[0]->e2 : "",
                    "e3" => $item->monthlyTargets ? $item->monthlyTargets[0]->e3 : "",
                    "t1" => $item->monthlyTargets ? $item->monthlyTargets[0]->t1 : "",
                    "time" => $item->monthlyTargets ? $item->monthlyTargets[0]->t1 : "",
                    "visible" => intval($cnt) > 0 ? true : false,
                    "daily" => $daily,
                    "count_daily" => $cnt
                ];
            });
    }
    protected function getHospitalDPCRData($emp_code, $sem_id, $month, $year, $month_index)
    {
        // $emp_code, $sem_id, $month, $year, $month_index
        $month_1 = $month;
        if ($month > 6) {
            $month_1 = $month - 6;
        }
        // dd($month_1, $month_index);
        // dd($month, $year);




        $data =
            HospitalTarget::with([
                'dpcr',
                'dpcr.programAndProject',
                'hDPCR',
                'hDPCR.hospitalOutput',
                'hDPCR.hospitalOutput.programAndProject',
                'hDPCR.hospitalOutput.programAndProject.MFO',
                'ipcr_Semestral',
                'monthlyTargets' => function ($query) use ($month_1, $year, $sem_id) {
                    $query->where('month', $month_1)
                        ->where('year', $year)
                        ->where('sem_id', $sem_id);
                },

                'monthlyTargets.dailyAccomplishments',
                'ipcr_Semestral',
                'ipcr_Semestral.probationaryTemporaryEmployee',
                'ipcr_Semestral.siblingSemestrals'
            ])
            ->where('ipcr_semestral_id', $sem_id)
            ->where('employee_code', $emp_code)
            ->whereHas('monthlyTargets', function ($query) use ($month_1, $year) {
                $query->where('month', $month_1)
                    ->where('year', $year);
            })
            ->orderBy('pcr_type', 'ASC')
            ->get()
            ->map(function ($item) use ($month_1, $emp_code, $year, $month_index) {
                $daily = [];
                // dd($item->monthlyTargets[0]);
                // dd($item);
                $output = "";
                $pm = "";

                $prescribed_period = "";
                $q1 = "";
                $q2 = "";
                $q3 = "";
                $e1 = "";
                $e2 = "";
                $e3 = "";
                $t1 = "";
                $idIFO = "";
                if ($item->pcr_type == "dpcr") {
                    $ifo = $item->dpcr;
                    // dd($ifo);
                    $idIFO = $item->idDPCR;
                    if ($ifo) {

                        $q1 = $ifo->quality1;
                        $q2 = $ifo->quality2;
                        $q3 = $ifo->quality3;
                        $e1 = $ifo->efficiency1;
                        $e2 = $ifo->efficiency2;
                        $e3 = $ifo->efficiency3;
                        $t1 = $ifo->timeliness;
                        $output = $ifo->output;

                        $pm = $ifo->performance_measure;
                        $prescribed_period = $ifo->prescribed_period;
                    }
                } else if ($item->pcr_type == "hdpcr") {
                    $ifo = $item->hDPCR;
                    $idIFO = $item->idHDPCR;
                    if ($ifo) {
                        $q1 = $ifo->quality1;
                        $q2 = $ifo->quality2;
                        $q3 = $ifo->quality3;
                        $e1 = $ifo->efficiency1;
                        $e2 = $ifo->efficiency2;
                        $e3 = $ifo->efficiency3;
                        $t1 = $ifo->timeliness;
                        $output = $ifo->output;

                        $pm = $ifo->performance_measure;
                        $prescribed_period = $ifo->prescribed_period;
                    }
                }
                // dd($ifo);
                // $ifo = $item->hpcr;
                if ($item->monthlyTargets) {
                    $daily = $item->monthlyTargets->flatMap(function ($monthly_item) use ($ifo) {
                        // Ensure dailyAccomplishments is a collection before calling map()
                        return $monthly_item->dailyAccomplishments ? $monthly_item->dailyAccomplishments->sortBy('date')->map(function ($daily_item) use ($ifo) {
                            return [
                                "individual_output" => $ifo->output,
                                "description" => $daily_item->description,
                                "date" => $daily_item->date
                            ];
                        }) : collect();
                    });
                }
                $cnt = count($daily);
                $ipcr_semestral = $item->ipcr_Semestral;
                $prob_tempo = optional($ipcr_semestral)->probationaryTemporaryEmployee;


                if ($cnt < 1) {
                    // dd($item->ipcr_Semestral);
                    // dd($prob_tempo, $sem_id);


                    if (optional($ipcr_semestral)->prob_type == 's') {
                        $daily = Daily_Accomplishment::where('sem_id', $item->ipcr_semestral_id)
                            ->whereMonth('date', $month_1)
                            ->whereYear('date', $year)
                            ->where('emp_code', $emp_code)
                            ->where('individual_final_output_id', $ifo->id)
                            ->get()
                            ->map(function ($item) use ($ifo) {
                                return [
                                    "individual_output" => optional($ifo)->output,
                                    "description" => $item->description,
                                    "date" => $item->date
                                ];
                            });
                    } else {
                        // dd($month_as_is);
                        $date_from_array = json_decode($prob_tempo->date_from, true) ?? [];
                        $date_to_array   = json_decode($prob_tempo->date_to, true) ?? [];
                        // $month_index = $month_1 - 1;

                        $date_from = $date_from_array[$month_index];
                        $date_to = $date_to_array[$month_index];
                        $sems = $ipcr_semestral->siblingSemestrals;

                        // dd($date_from, $date_to, $sems->pluck('id'), $emp_code, $ifo);
                        // dd($sems);
                        // dd($sems->pluck('id'));
                        $daily = Daily_Accomplishment::whereIn('sem_id', $sems->pluck('id'))
                            ->whereBetween('date', [$date_from, $date_to])
                            ->where('emp_code', $emp_code)
                            ->where(function ($query) use ($ifo) {
                                $query->where('individual_final_output_id', $ifo->id)
                                    ->OrWHere('idHDPCR', $ifo->id);
                            })

                            ->get()
                            ->map(function ($item) use ($ifo) {
                                return [
                                    "individual_output" => optional($ifo)->output,
                                    "description" => $item->description,
                                    "date" => $item->date
                                ];
                            });
                    }
                }
                $cnt = count($daily);
                // dd($item);
                // dd(count($daily));
                // dd($item->pcr_type);
                return [
                    "type" => $item->type,
                    "ipcr_type" => $item->pcr_type,
                    "sem_id" => $item->ipcr_semestral_id,
                    "idifo" => $idIFO,
                    "output" => $output,
                    "individual_output" => $output,
                    "performance_measure" => $pm,
                    "prescribed_period" => $prescribed_period,
                    "quality1" => $q1,
                    "quality2" => $q2,
                    "quality3" => $q3,
                    "efficiency1" => $e1,
                    "efficiency2" => $e2,
                    "efficiency3" => $e3,
                    "timeliness" => $t1,
                    "monthly_rating_id" => $item->monthlyTargets ? $item->monthlyTargets[0]->id : "",
                    "q1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q1 ? floatval($item->monthlyTargets[0]->q1) : 0) : "0",
                    "q2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q2 ? floatval($item->monthlyTargets[0]->q2) : 0) : "0",
                    "q3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q3 ? floatval($item->monthlyTargets[0]->q3) : 0) : "0",
                    "e1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e1 ? floatval($item->monthlyTargets[0]->e1) : 0) : "0",
                    "e2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e2 ? floatval($item->monthlyTargets[0]->e2) : 0) : "0",
                    "e3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e3 ? floatval($item->monthlyTargets[0]->e3) : 0) : "0",
                    "t1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
                    "time" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
                    "visible" => intval($cnt) > 0 ? true : false,
                    "daily" => $daily,
                    "count_daily" => $cnt
                ];
            });

        return $data;
    }
    protected function getHospitalSPCRData($emp_code, $sem_id, $month, $year)
    {
        $month_1 = $month;
        // dd($month);
        if (intval($month) > 6) {
            $month_1 = intval($month) - 6;
        }
        // dd("hsec", $month);
        // dd($month_1, $sem_id, $emp_code, $year);
        $data =
            HospitalTarget::with([
                'hSPCR',
                'hSPCR.hospitalDivisionOutput',
                'hSPCR.hospitalDivisionOutput.hospitalOutput',
                'hSPCR.hospitalDivisionOutput.hospitalOutput.programAndProject',
                'hSPCR.hospitalDivisionOutput.hospitalOutput.programAndProject.MFO',
                'hIPCR',
                'ipcr_Semestral',
                'monthlyTargets',
                // => function ($query) use ($month, $year) {
                //     $query->where('month', $month)
                //         ->where('year', $year);
                // },

                'monthlyTargets.dailyAccomplishments',
                'ipcr_Semestral',
                'ipcr_Semestral.probationaryTemporaryEmployee',
                'ipcr_Semestral.siblingSemestrals'
            ])
            ->where('ipcr_semestral_id', $sem_id)
            ->where('employee_code', $emp_code)
            ->whereHas('monthlyTargets', function ($query) use ($month_1, $year) {
                $query->where('month', $month_1)
                    ->where('year', $year);
            })
            ->orderBy('pcr_type', 'ASC')
            ->get()
            ->map(function ($item) use ($month_1, $emp_code, $year) {
                // dd($month_1, $emp_code, $year, $item);
                // dd($item->monthlyTargets);
                $daily = [];
                // dd($item);
                $ifo = $item->hSPCR;

                if ($item->monthlyTargets) {
                    $daily = $item->monthlyTargets->flatMap(function ($monthly_item) use ($ifo) {
                        // Ensure dailyAccomplishments is a collection before calling map()
                        return $monthly_item->dailyAccomplishments ? $monthly_item->dailyAccomplishments->sortBy('date')->map(function ($daily_item) use ($ifo) {
                            return [
                                "individual_output" => optional($ifo)->output,
                                "description" => optional($daily_item)->description,
                                "date" => optional($daily_item)->date
                            ];
                        }) : collect();
                    });
                }
                // dd($daily);
                // dd($item->monthlyTargets, $month_1, $daily);
                $daily_unfiltered = $daily;
                $fallbackMonth = $month_1;
                $daily = $daily->filter(function ($item) use ($month_1) {
                    return Carbon::parse(trim($item['date'], '*'))->month == $month_1;
                });

                if ($daily->isEmpty()) {
                    $fallbackMonth = $month_1 < 6 ? $month_1 + 6 : $month_1 - 6;

                    $daily = $daily_unfiltered->filter(function ($item) use ($fallbackMonth) {
                        return Carbon::parse(trim($item['date'], '*'))->month == $fallbackMonth;
                    });
                }
                // $daily_unfiltered,
                // dd($daily_unfiltered, $daily, $month_1, $fallbackMonth, $item->monthlyTargets);
                $daily = $daily->values();
                $cnt = count($daily);
                $ipcr_semestral = $item->ipcr_Semestral;
                $prob_tempo = optional($ipcr_semestral)->probationaryTemporaryEmployee;


                if ($cnt < 1) {
                    // dd($item->ipcr_Semestral);
                    // dd($prob_tempo, $sem_id);


                    if (optional($ipcr_semestral)->prob_type == 's') {
                        // dd($item);
                        $daily = Daily_Accomplishment::where('sem_id', $item->ipcr_semestral_id)
                            ->whereMonth('date', $month_1)
                            ->whereYear('date', $year)
                            ->where('emp_code', $emp_code)
                            ->where('individual_final_output_id', optional($ifo)->id)
                            ->get()
                            ->map(function ($item) use ($ifo) {
                                return [
                                    "individual_output" => optional($ifo)->output,
                                    "description" => $item->description,
                                    "date" => $item->date
                                ];
                            });
                    } else {
                        // dd($month_as_is);
                        $date_from_array = json_decode($prob_tempo->date_from, true) ?? [];
                        $date_to_array   = json_decode($prob_tempo->date_to, true) ?? [];
                        $month_index = $month_1 - 1;
                        // dd($month_index);
                        $date_from = $date_from_array[$month_index];
                        $date_to = $date_to_array[$month_index];
                        $sems = $ipcr_semestral->siblingSemestrals;

                        // dd($date_from, $date_to, $sems->pluck('id'), $emp_code, $ifo);
                        // dd($sems);
                        // dd($sems->pluck('id'));
                        $daily = Daily_Accomplishment::whereIn('sem_id', $sems->pluck('id'))
                            ->whereBetween('date', [$date_from, $date_to])
                            ->where('emp_code', $emp_code)
                            ->where(function ($query) use ($ifo) {
                                $query->where('individual_final_output_id', $ifo->id)
                                    ->OrWHere('idHSPCR', $ifo->id);
                            })

                            ->get()
                            ->map(function ($item) use ($ifo) {
                                return [
                                    "individual_output" => optional($ifo)->output,
                                    "description" => $item->description,
                                    "date" => $item->date
                                ];
                            });
                    }
                }
                $output = "";
                $pm = "";
                $prescribed_period = "";
                $quality1 = "";
                $quality2 = "";
                $quality3 = "";
                $efficiency1 = "";
                $efficiency2 = "";
                $efficiency3 = "";
                $timeliness = "";
                $cnt = count($daily);
                if ($item->pcr_type == 'hspcr') {
                    $output = $item->hSPCR ? $item->hSPCR->output : "";
                    $pm = $item->hSPCR ? $item->hSPCR->performance_measure : "";
                    $prescribed_period = $item->hSPCR ? $item->hSPCR->prescribed_period : "";
                    $quality1 = $item->hSPCR ? $item->hSPCR->quality1 : "";
                    $quality2 = $item->hSPCR ? $item->hSPCR->quality2 : "";
                    $quality3 = $item->hSPCR ? $item->hSPCR->quality3 : "";
                    $efficiency1 = $item->hSPCR ? $item->hSPCR->efficiency1 : "";
                    $efficiency2 = $item->hSPCR ? $item->hSPCR->efficiency2 : "";
                    $efficiency3 = $item->hSPCR ? $item->hSPCR->efficiency3 : "";
                    $timeliness = $item->hSPCR ? $item->hSPCR->timeliness : "";
                } else if ($item->pcr_type == 'hipcr') {
                    $output = $item->hIPCR ? $item->hIPCR->output : "";
                    $pm = $item->hIPCR ? $item->hIPCR->performance_measure : "";
                    $prescribed_period = $item->hIPCR ? $item->hIPCR->prescribed_period : "";
                    $quality1 = $item->hIPCR ? $item->hIPCR->quality1 : "";
                    $quality2 = $item->hIPCR ? $item->hIPCR->quality2 : "";
                    $quality3 = $item->hIPCR ? $item->hIPCR->quality3 : "";
                    $efficiency1 = $item->hIPCR ? $item->hIPCR->efficiency1 : "";
                    $efficiency2 = $item->hIPCR ? $item->hIPCR->efficiency2 : "";
                    $efficiency3 = $item->hIPCR ? $item->hIPCR->efficiency3 : "";
                    $timeliness = $item->hIPCR ? $item->hIPCR->timeliness : "";
                }
                // dd(count($daily));
                // dd($item);
                // if($item->pcr_type)
                // dd($monthlyTarget);
                $monthlyTarget = $item->monthlyTargets[0] ?? $item->monthlyTargets->first();
                return [
                    "type" => $item->type,
                    "ipcr_type" => $item->pcr_type,
                    "sem_id" => $item->ipcr_semestral_id,
                    "idifo" => $item->idHSPCR,
                    "output" => $output,
                    "individual_output" => $output,

                    // $pm = $ifo->performance_measure;
                    "performance_measure" => $pm,
                    "prescribed_period" => $prescribed_period,
                    "quality1" => $quality1,
                    "quality2" => $quality2,
                    "quality3" => $quality3,
                    "efficiency1" => $efficiency1,
                    "efficiency2" => $efficiency2,
                    "efficiency3" => $efficiency3,
                    "timeliness" => $timeliness,
                    // "monthly_rating_id" => $item->monthlyTargets ? $item->monthlyTargets[0]->id : "",
                    // "monthly_rating_id" => optional($item->monthlyTargets->first())->id ?? "",
                    "monthly_rating_id" => $monthlyTarget->id ?? "",
                    "q1" => floatval($monthlyTarget->q1 ?? 0),
                    "q2" => floatval($monthlyTarget->q2 ?? 0),
                    "q3" => floatval($monthlyTarget->q3 ?? 0),
                    "e1" => floatval($monthlyTarget->e1 ?? 0),
                    "e2" => floatval($monthlyTarget->e2 ?? 0),
                    "e3" => floatval($monthlyTarget->e3 ?? 0),
                    "t1" => floatval($monthlyTarget->t1 ?? 0),
                    "time" => floatval($monthlyTarget->t1 ?? 0),
                    // "q1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q1 ? floatval($item->monthlyTargets[0]->q1) : 0) : "0",
                    // "q2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q2 ? floatval($item->monthlyTargets[0]->q2) : 0) : "0",
                    // "q3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q3 ? floatval($item->monthlyTargets[0]->q3) : 0) : "0",
                    // "e1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e1 ? floatval($item->monthlyTargets[0]->e1) : 0) : "0",
                    // "e2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e2 ? floatval($item->monthlyTargets[0]->e2) : 0) : "0",
                    // "e3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e3 ? floatval($item->monthlyTargets[0]->e3) : 0) : "0",
                    // "t1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
                    // "time" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
                    "visible" => intval($cnt) > 0 ? true : false,
                    "daily" => $daily,
                    "count_daily" => $cnt
                ];
            });
        // dd($data, $month_1, $sem_id, $emp_code, $year);
        return $data;
    }
    protected function getHospitalIPCRData($emp_code, $sem_id, $month, $year, $month_index, $ipcr_sem)
    {
        // dd($month);
        // dd($month_index);
        // dd(" emp_code: ".$emp_code." sem_id: ".$sem_id." month: ".$month." year: ".$year);
        // dd(HospitalTarget::with('monthlyTargets')
        //     ->where('ipcr_semestral_id', $sem_id)
        //     // ->whereHas('monthlyTargets', function ($query) use ($month, $year) {
        //     //         $query->where('month', $month)
        //     //             ->where('year', $year);
        //     //     })
        //     ->where('employee_code', $emp_code)->get());
        // dd($ipcr_sem);
        $month_1 = $month;
        if (intval($month) > 6) {
            $month_1 = intval($month) - 6;
        }
        // $dt111=HospitalTarget::with('monthlyTargets')
        //     ->where('ipcr_semestral_id', $sem_id)
        //     // ->whereHas('monthlyTargets', function ($query) use ($month_1, $year) {
        //     //         $query->where('month', $month_1)
        //     //             ->where('year', $year);
        //     //     })
        //     ->where('employee_code', $emp_code)->get();
        // dd($dt111);
        // dd($month, $month_1, $sem_id);
        // dd($ipcr_sem,$month_index);
        $prob_type = optional($ipcr_sem)->prob_type;
        $date_from_raw = optional(optional($ipcr_sem)->probationaryTemporaryEmployee)->date_from;
        $month_search = $month_1;
        if ($prob_type != 's') {
            $date_from_array = json_decode($date_from_raw, true) ?? [];
            $date_from = $date_from_array[$month_index];
            $month_search = date('m', strtotime($date_from));
        }
        // dd($date_from);
        // dd($ipcr_sem);
        $data = HospitalTarget::with([
            'ipcr',
            'ipcr.divisionOutput',
            'ipcr.divisionOutput.programAndProject',
            'ipcr.divisionOutput.programAndProject.MFO',
            'hIPCR',
            'hIPCR.hospitalSectionOutput',
            'hIPCR.hospitalSectionOutput.hospitalDivisionOutput',
            'hIPCR.hospitalSectionOutput.hospitalDivisionOutput.hospitalOutput',
            'hIPCR.hospitalSectionOutput.hospitalDivisionOutput.hospitalOutput.programAndProject',
            'hIPCR.hospitalSectionOutput.hospitalDivisionOutput.hospitalOutput.programAndProject.MFO',
            'ipcr_Semestral',
            // 'ipcr_Semestral.monthlyAccomplishments',
            'monthlyTargets' => function ($query) use ($month_1, $month_search, $prob_type, $year, $sem_id) {
                $query->where('month', $prob_type == 's' ? $month_1 : $month_search)
                    ->where('sem_id', $sem_id);
            },

            'monthlyTargets.dailyAccomplishments',
            'hSPCR',
            'hSPCR.hospitalDivisionOutput',
            'hSPCR.hospitalDivisionOutput.hospitalOutput',
            'hSPCR.hospitalDivisionOutput.hospitalOutput.programAndProject',
            'hSPCR.hospitalDivisionOutput.hospitalOutput.programAndProject.MFO',
            'ipcr_Semestral.dailyAccomplishments',
            'ipcr_Semestral.probationaryTemporaryEmployee',
            'ipcr_Semestral.siblingSemestrals.dailyAccomplishments'

        ])
            ->where('ipcr_semestral_id', $sem_id)
            ->where('employee_code', $emp_code)
            ->whereHas('monthlyTargets', function ($query) use ($month_1, $month_search, $year, $prob_type) {
                $query->where('month', $prob_type == 's' ? $month_1 : $month_search);
                // ->where('year', $year);
            })
            ->orderBy('pcr_type', 'ASC')
            ->get()
            ->map(function ($item) use ($month_1, $year, $emp_code, $month_index, $ipcr_sem, $month_search, $prob_type) {
                // dd($prob_type);
                // dd($item);
                $daily = [];
                // dd($item);
                // dd($item);
                $output = "";
                $pm = "";
                $prescribed_period = "";
                $q1 = "";
                $q2 = "";
                $q3 = "";
                $e1 = "";
                $e2 = "";
                $e3 = "";
                $t1 = "";
                $idIFO = "";
                $ipcr_semestral = $item->ipcr_Semestral;
                $prob_tempo = optional($ipcr_sem)->probationaryTemporaryEmployee;
                // dd($item->pcr_type, $prob_tempo, $item);
                if ($item->pcr_type == "ipcr") {
                    $ifo = $item->ipcr;
                    // dd($item);
                    $idIFO = $item->idIPCR;
                    if ($ifo) {
                        $pm = $ifo->performance_measure;
                        $prescribed_period = $ifo->prescribed_period;
                        $q1 = $ifo->quality1;
                        $q2 = $ifo->quality2;
                        $q3 = $ifo->quality3;
                        $e1 = $ifo->efficiency1;
                        $e2 = $ifo->efficiency2;
                        $e3 = $ifo->efficiency3;
                        $t1 = $ifo->timeliness;
                        $output = $ifo->individual_output;
                    }
                } else if ($item->pcr_type == "hipcr") {
                    $ifo = $item->hIPCR;
                    $idIFO = $item->idHIPCR;
                    if ($ifo) {
                        $q1 = $ifo->quality1;
                        $q2 = $ifo->quality2;
                        $q3 = $ifo->quality3;
                        $e1 = $ifo->efficiency1;
                        $e2 = $ifo->efficiency2;
                        $e3 = $ifo->efficiency3;
                        $t1 = $ifo->timeliness;
                        $output = $ifo->output;
                        $pm = $ifo->performance_measure;
                        $prescribed_period = $ifo->prescribed_period;
                    }
                } else if ($item->pcr_type == "hspcr") {
                    $ifo = $item->hSPCR;
                    // $ifo = $item->hIPCR;
                    $idIFO = $item->idHSPCR;
                    if ($ifo) {
                        $q1 = $ifo->quality1;
                        $q2 = $ifo->quality2;
                        $q3 = $ifo->quality3;
                        $e1 = $ifo->efficiency1;
                        $e2 = $ifo->efficiency2;
                        $e3 = $ifo->efficiency3;
                        $t1 = $ifo->timeliness;
                        $output = $ifo->output;
                        $pm = $ifo->performance_measure;
                        $prescribed_period = $ifo->prescribed_period;
                    }
                } else {
                    // dd($item->pcr_type);
                }
                // dd($ifo);
                // $ifo = $item->hpcr;
                if ($item->monthlyTargets) {
                    $daily = $item->monthlyTargets->flatMap(function ($monthly_item) use ($ifo, $month_1) {
                        // Ensure dailyAccomplishments is a collection before calling map()
                        return $monthly_item->dailyAccomplishments ? $monthly_item->dailyAccomplishments->sortBy('date')
                            ->map(function ($daily_item) use ($ifo) {
                                return [
                                    "individual_output" => $ifo->output,
                                    "description" => $daily_item->description,
                                    "date" => $daily_item->date
                                ];
                            }) : collect();
                    });
                    // dd($item->monthlyTargets);
                }
                $daily1 = $daily;
                $cnt = count($daily);

                if ($cnt < 1) {
                    // dd(optional($ipcr_semestral)->prob_type);

                    if (optional($ipcr_semestral)->prob_type == 's') {

                        $daily = Daily_Accomplishment::where('sem_id', $item->ipcr_semestral_id)
                            ->whereMonth('date', $month_1)
                            ->whereYear('date', $year)
                            ->where('emp_code', $emp_code)
                            ->where('individual_final_output_id', $ifo->id)
                            ->get()
                            ->map(function ($item) use ($ifo) {
                                return [
                                    "individual_output" => optional($ifo)->output,
                                    "description" => $item->description,
                                    "date" => $item->date
                                ];
                            });
                    } else {
                        // dd($month_as_is);
                        $month_index = $month_1 - 1;
                        // dd($month_index, $month_1);
                        // dd($item->ipcr_semestral)
                        $date_from_array = json_decode($prob_tempo->date_from, true) ?? [];
                        $date_to_array   = json_decode($prob_tempo->date_to, true) ?? [];
                        $month_index = collect($date_from_array)->search(function ($date) use ($month_search) {

                            if (!$date) {
                                return false;
                            }

                            return \Carbon\Carbon::parse($date)->month == $month_search;
                        });
                        // dd($month_index, $month_index1);
                        $date_from = $date_from_array[$month_index];
                        $date_to = $date_to_array[$month_index];

                        // $sems=$ipcr_semestral->siblingSemestrals;

                        // dd($date_from, $date_to, $sems->pluck('id'), $emp_code, $ifo);
                        // dd($sems);
                        // dd($sems->pluck('id'));

                        // dd($sems->pluck('id'), $date_from, $date_to, $emp_code);
                        // $daily = Daily_Accomplishment::whereIn('sem_id', $sems->pluck('id'))
                        //     ->whereBetween('date', [$date_from, $date_to])
                        //     ->where('emp_code', $emp_code)
                        //     ->where(function($query)use($ifo){
                        //         $query->where('individual_final_output_id', $ifo->id)
                        //         ->OrWHere('idHIPCR', $ifo->id);
                        //     })

                        //     ->get()
                        //     ->map(function ($item) use ($ifo) {
                        //         return [
                        //             "individual_output" => optional($ifo)->output,
                        //             "description" => $item->description,
                        //             "date" => $item->date
                        //         ];
                        //     });
                        $daily = collect(optional($item->ipcr_Semestral)->siblingSemestrals)
                            ->flatMap->dailyAccomplishments
                            ->whereBetween('date', [$date_from, $date_to])
                            ->filter(function ($item) use ($ifo) {
                                return $item->individual_final_output_id == $ifo->id
                                    || $item->idHIPCR == $ifo->id;
                            })
                            ->map(function ($item) use ($ifo) {
                                // $ifo = $item->individualFinalOutput;

                                return [
                                    "individual_output" => optional($ifo)->output,
                                    "description"       => $item->description,
                                    "date"              => $item->date,
                                ];
                            })
                            ->values();

                        // dd($date_from, $date_to, $daily, $dailyS, $sems->pluck('id'), $sems);
                        // dd($month_1, $month_index, $date_from, $date_to, $daily);
                    }
                }
                $cnt = count($daily);

                // if($item->id==50662){
                //     dd($daily1, $daily);
                // }
                // dd(count($daily));
                return [
                    "id" => $item->id,
                    "type" => $item->type,
                    "ipcr_type" => $item->ipcr_type,
                    "sem_id" => $item->ipcr_semestral_id,
                    "idifo" => $idIFO,
                    "output" => $output,
                    "individual_output" => $output,
                    "performance_measure" => $pm,
                    "prescribed_period" => $prescribed_period,
                    "quality1" => $q1,
                    "quality2" => $q2,
                    "quality3" => $q3,
                    "efficiency1" => $e1,
                    "efficiency2" => $e2,
                    "efficiency3" => $e3,
                    "timeliness" => $t1,
                    "monthly_rating_id" => $item->monthlyTargets ? $item->monthlyTargets[0]->id : "",
                    "q1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q1 ? floatval($item->monthlyTargets[0]->q1) : 0) : "0",
                    "q2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q2 ? floatval($item->monthlyTargets[0]->q2) : 0) : "0",
                    "q3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q3 ? floatval($item->monthlyTargets[0]->q3) : 0) : "0",
                    "e1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e1 ? floatval($item->monthlyTargets[0]->e1) : 0) : "0",
                    "e2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e2 ? floatval($item->monthlyTargets[0]->e2) : 0) : "0",
                    "e3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e3 ? floatval($item->monthlyTargets[0]->e3) : 0) : "0",
                    "t1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
                    "time" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
                    "visible" => intval($cnt) > 0 ? true : false,
                    "daily" => $daily,
                    "count_daily" => $cnt
                ];
            });
        // dd($data->pluck('id'));
        return $data;
    }
    public function transfer_monthly_target()
    {
        $semestrals = Ipcr_Semestral::select('id', 'emp_code')
            ->where('year', 2026)
            ->where('sem', 2)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('monthly_targets')
                    ->whereColumn('monthly_targets.sem_id', 'ipcr__semestrals.id')
                    ->where('month', 7)
                    ->where(function ($q) {
                        $q->where('q1', '<>', 0)
                            ->orWhere('q2', '<>', 0)
                            ->orWhere('q3', '<>', 0)
                            ->orWhere('e1', '<>', 0)
                            ->orWhere('e2', '<>', 0)
                            ->orWhere('e3', '<>', 0)
                            ->orWhere('t1', '<>', 0);
                    });
            })
            ->get();
        return $semestrals;
    }
}
// HospitalTarget::with([
//     'ipcr',
//     'ipcr.divisionOutput',
//     'ipcr.divisionOutput.programAndProject',
//     'ipcr.divisionOutput.programAndProject.MFO',
//     'hIPCR',
//     'hIPCR.hospitalSectionOutput',
//     'hIPCR.hospitalSectionOutput.hospitalDivisionOutput',
//     'hIPCR.hospitalSectionOutput.hospitalDivisionOutput.hospitalOutput',
//     'hIPCR.hospitalSectionOutput.hospitalDivisionOutput.hospitalOutput.programAndProject',
//     'hIPCR.hospitalSectionOutput.hospitalDivisionOutput.hospitalOutput.programAndProject.MFO',
//     'ipcr_Semestral',
//     'monthlyTargets' => function ($query) use ($month, $year) {
//         $query->where('month', $month)
//             ->where('year', $year);
//     },

//     'monthlyTargets.dailyAccomplishments'
// ])
// ->where('ipcr_semestral_id', $sem_id)
// ->where('employee_code', $emp_code)
// ->whereHas('monthlyTargets', function ($query) use ($month, $year) {
//     $query->where('month', $month)
//         ->where('year', $year);
// })
// ->orderBy('pcr_type', 'ASC')
// ->get()
// ->map(function ($item) {
//     $daily = [];
//     // dd($item);
//     // dd($item);
//     $output = "";
//     $pm = "";
//     $prescribed_period = "";
//     $q1 = "";
//     $q2 = "";
//     $q3 = "";
//     $e1 = "";
//     $e2 = "";
//     $e3 = "";
//     $t1 = "";
//     $idIFO = "";
//     if ($item->pcr_type == "ipcr") {
//         $ifo = $item->ipcr;
//         // dd($item);
//         $idIFO = $item->idIPCR;
//         if ($ifo) {
//             $pm = $ifo->performance_measure;
//             $prescribed_period = $ifo->prescribed_period;
//             $q1 = $ifo->quality1;
//             $q2 = $ifo->quality2;
//             $q3 = $ifo->quality3;
//             $e1 = $ifo->efficiency1;
//             $e2 = $ifo->efficiency2;
//             $e3 = $ifo->efficiency3;
//             $t1 = $ifo->timeliness;
//             $output = $ifo->individual_output;
//         }
//     } else if ($item->pcr_type == "hipcr") {
//         $ifo = $item->hIPCR;
//         $idIFO = $item->idHIPCR;
//         if ($ifo) {
//             $q1 = $ifo->quality1;
//             $q2 = $ifo->quality2;
//             $q3 = $ifo->quality3;
//             $e1 = $ifo->efficiency1;
//             $e2 = $ifo->efficiency2;
//             $e3 = $ifo->efficiency3;
//             $t1 = $ifo->timeliness;
//             $output = $ifo->output;
//             $pm = $ifo->performance_measure;
//             $prescribed_period = $ifo->prescribed_period;
//         }
//     } else {
//         // dd($item->pcr_type);
//     }
//     // dd($ifo);
//     // $ifo = $item->hpcr;
//     if ($item->monthlyTargets) {
//         $daily = $item->monthlyTargets->flatMap(function ($monthly_item) use ($ifo) {
//             // Ensure dailyAccomplishments is a collection before calling map()
//             return $monthly_item->dailyAccomplishments ? $monthly_item->dailyAccomplishments->sortBy('date')->map(function ($daily_item) use ($ifo) {
//                 return [
//                     "individual_output" => $ifo->output,
//                     "description" => $daily_item->description,
//                     "date" => $daily_item->date
//                 ];
//             }) : collect();
//         });
//     }
//     $cnt = count($daily);
//     // dd(count($daily));
//     return [
//         "type" => $item->type,
//         "ipcr_type" => $item->ipcr_type,
//         "sem_id" => $item->ipcr_semestral_id,
//         "idifo" => $idIFO,
//         "output" => $output,
//         "individual_output" => $output,
//         "performance_measure" => $pm,
//         "prescribed_period" => $prescribed_period,
//         "quality1" => $q1,
//         "quality2" => $q2,
//         "quality3" => $q3,
//         "efficiency1" => $e1,
//         "efficiency2" => $e2,
//         "efficiency3" => $e3,
//         "timeliness" => $t1,
//         "monthly_rating_id" => $item->monthlyTargets ? $item->monthlyTargets[0]->id : "",
//         "q1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q1 ? floatval($item->monthlyTargets[0]->q1) : 0) : "0",
//         "q2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q2 ? floatval($item->monthlyTargets[0]->q2) : 0) : "0",
//         "q3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->q3 ? floatval($item->monthlyTargets[0]->q3) : 0) : "0",
//         "e1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e1 ? floatval($item->monthlyTargets[0]->e1) : 0) : "0",
//         "e2" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e2 ? floatval($item->monthlyTargets[0]->e2) : 0) : "0",
//         "e3" => $item->monthlyTargets ? ($item->monthlyTargets[0]->e3 ? floatval($item->monthlyTargets[0]->e3) : 0) : "0",
//         "t1" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
//         "time" => $item->monthlyTargets ? ($item->monthlyTargets[0]->t1 ? floatval($item->monthlyTargets[0]->t1) : 0) : "0",
//         "visible" => intval($cnt) > 0 ? true : false,
//         "daily" => $daily,
//         "count_daily" => $cnt
//     ];
// });
