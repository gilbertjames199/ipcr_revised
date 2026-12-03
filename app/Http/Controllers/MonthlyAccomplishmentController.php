<?php

namespace App\Http\Controllers;

use App\Models\CoachingReport;
use App\Models\Division;
use App\Models\EmployeeSpecialDepartment;
use App\Models\FFUNCCOD;
use App\Models\Ipcr_Semestral;
use App\Models\IPCRTargets;
use App\Models\MonthlyAccomplishment;
use App\Models\MonthlyAccomplishmentRating;
use App\Models\MonthlyTarget;
use App\Models\Office;
use App\Models\ProbationaryTemporaryEmployees;
use App\Models\ReturnRemarks;
use App\Models\TimeRange;
use App\Models\UserEmployees;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MonthlyAccomplishmentController extends Controller
{
    protected $model, $ipcr_sem;
    public function __construct(MonthlyAccomplishment $model, Ipcr_Semestral $ipcr_sem)
    {
        $this->model = $model;
        $this->ipcr_sem = $ipcr_sem;
    }
    public function approve_monthly(Request $request)
    {
        $empl_code = auth()->user()->username;

        $my_data = UserEmployees::where('empl_id', auth()->user()->username)->first();
        // dd(auth()->user());
        $is_pghead = $my_data->is_pghead;


        // $accomplished = $accomp_review->concat($accomp_approve);
        // dd($request->status);
        $accomplishments = MonthlyAccomplishment::with([
            'ipcrSemestral',
            'ipcrSemestral.monthly_accomplishment',
            'ipcrSemestral.userEmployee',
            'ipcrSemestral.immediate',
            'ipcrSemestral.next_higher1',
            'ipcrSemestral.probationaryTemporaryEmployee',
        ])
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->whereHas('ipcrSemestral', function ($query) use ($empl_code) {
                $query->where(function ($query) use ($empl_code) {
                    $query->where(function ($query) use ($empl_code) {
                        $query->where('ipcr__semestrals.immediate_id', $empl_code)
                            ->where('ipcr_monthly_accomplishments.status', '=', '0');
                    })
                        ->orWhere(function ($query) use ($empl_code) {
                            $query->where('ipcr__semestrals.next_higher', $empl_code)
                                ->where('ipcr_monthly_accomplishments.status', '>', '0')
                                ->where('ipcr_monthly_accomplishments.status', '<', '2');
                        });
                })
                    ->where('year', '>', '2024');
            })
            ->when($request->search,  function ($query, $searchItem) use ($request) {
                $query->whereHas('ipcrSemestral.userEmployee', function ($query) use ($request) {
                    $query->where('user_employees.employee_name', 'LIKE', '%' . $request->search . '%');
                });
            })
            ->paginate(10)
            ->through(function ($item) {
                $suff_imm = "";
                $post_imm = "";

                $suff_next = "";
                $post_next = "";
                $imm_emp = $item->ipcrSemestral->immediate;
                if ($imm_emp) {
                    if ($imm_emp->suffix_name) {
                        $suff_imm = ', ' . $imm_emp->suffix_name;
                    }
                    if ($imm_emp->postfix_name) {
                        $post_imm = ', ' . $imm_emp->postfix_name;
                    }
                    $imm = $imm_emp->first_name . ' ' . $imm_emp->last_name . '' . $suff_imm . '' . $post_imm;
                }


                $nx = $item->ipcrSemestral->next_higher1;
                if ($nx) {
                    if ($nx->suffix_name) {
                        $suff_next = ', ' . $nx->suffix_name;
                    }
                    if ($nx->postfix_name) {
                        $post_next = ', ' . $nx->postfix_name;
                    }
                    $next = $nx->first_name . ' ' . $nx->last_name . '' . $suff_next . '' . $post_next;
                }
                // dd($item->ipcrSemestral->immediate_id);
                // dd($item);

                $dateFromRaw = optional(optional(optional($item)->ipcrSemestral)->probationaryTemporaryEmployee)->date_from;
                $dateToRaw   = optional(optional(optional($item)->ipcrSemestral)->probationaryTemporaryEmployee)->date_to;

                $dateFrom = is_string($dateFromRaw) ? json_decode($dateFromRaw, true) : $dateFromRaw;
                $dateTo   = is_string($dateToRaw) ? json_decode($dateToRaw, true) : $dateToRaw;

                // fallback if json_decode fails (invalid JSON)
                $dateFrom = json_last_error() === JSON_ERROR_NONE ? $dateFrom : $dateFromRaw;
                $dateTo   = json_last_error() === JSON_ERROR_NONE ? $dateTo : $dateToRaw;


                $index = $item->month;
                // dd($item);


                // count
                $pendingCount = $item->ipcrSemestral->monthly_accomplishment
                    ->where('status', '<', 1)
                    ->count();

                $coaching_reports  = CoachingReport::where('employee_cats_id', $item->ipcrSemestral->employee_code)->count();
                // dd($coaching_reports);
                // dd($item);
                // dd($item->ipcrSemestral->id);
                if ($item->ipcrSemestral->id == 16548) {
                    // dd($pendingCount);
                } else {
                    // dd("fsdfjhksdjkfdhsfdsf1;", $item->ipcrSemestral);
                }
                return [
                    //SEMESTRAL
                    'id' => $item->ipcrSemestral->id,
                    'status' => $item->ipcrSemestral->status,
                    'year' => $item->ipcrSemestral->year,
                    'sem' => $item->ipcrSemestral->sem,
                    'employee_name' => $item->ipcrSemestral->userEmployee->employee_name,
                    'empl_id' => $item->ipcrSemestral->userEmployee->empl_id,
                    'position' => $item->ipcrSemestral->userEmployee->position_long_title,
                    'office' => $item->ipcrSemestral->department,
                    'division' => $item->ipcrSemestral->division_name ? $item->ipcrSemestral->division_name : '',
                    'immediate' => $imm,
                    "imm_id" => $item->ipcrSemestral->immediate_id,
                    'next_higher' => $next,
                    'next_id' => $item->ipcrSemestral->next_higher,
                    //MONTHLY
                    'accomp_id' => $item->id,
                    'month' => $item->month,
                    'a_year' => $item->year,
                    'a_status' => $item->status,
                    'prob_type' => $item->ipcrSemestral->prob_type,
                    'date_from' => ($index !== null && isset($dateFrom[floatval($index) - 1])) ? $dateFrom[floatval($index) - 1] : null,
                    'date_to'   => ($index !== null && isset($dateTo[floatval($index) - 1]))   ? $dateTo[floatval($index) - 1]   : null,
                    'employment_type_descr' => $item->ipcrSemestral->employment_type,
                    'pgHead' => $item->ipcrSemestral->pg_dept_head,
                    'emp_type' => employee_division_head($item->ipcrSemestral->userEmployee->empl_id),
                    'pending_count' => $pendingCount,
                    'coaching_reports' => $coaching_reports
                ];
            });
        // dd($accomplishments->pluck('employee_name'), $accomplishments->pluck('id'));
        // dd(request()->getSchemeAndHttpHost());
        $emp = UserEmployees::where('empl_id', auth()->user()->username)
            ->first();

        $emp = auth()->user()->load([
            'userEmployee',
            'userEmployee.Office',
            'userEmployee.Office.pgHead'
        ]);
        // dd($emp);
        // $dept = "";

        $pgHead = "";
        if ($emp->userEmployee) {
            if ($emp->userEmployee->Office) {
                // $dept = $emp->userEmployee->Office->office;
                if ($emp->userEmployee->Office->pgHead) {
                    $pgHead = $emp->userEmployee->Office->pgHead;
                    $pgHead = $pgHead->first_name . ' ' . $pgHead->middle_name[0] . '. ' . $pgHead->last_name;
                }
            }
        }

        // dd('app monthly');
        return inertia(
            'IPCR/Review_Accomplishments/Index',
            [
                'accomplishments' => $accomplishments,
                "pghead" => $pgHead,
                "filters" => $request->only(['search']),
            ]
        );
    }
    public function specific_accomplishment(Request $request)
    {
        // dd('specific_accomplishment');
        $month = $request->month;
        $sel_month = $month;
        if ($month > 6) {
            $sel_month = $month - 6;
        }
        $ipcr_semestral_id = $request->ipcr_semestral_id;
        $accomp_id = $request->accomp_id;
        $empl_code = $request->empl_id;
        // dd('specific_accomplishment: ' . $accomp_id);
        // $accomp = IPCRTargets::select(
        //     'i_p_c_r_targets.ipcr_code',
        //     'i_p_c_r_targets.month_' . $month . ' AS month',
        //     'i_p_c_r_targets.quantity_sem',
        //     'i_p_c_r_targets.ipcr_type',
        //     'individual_final_outputs.individual_output'
        // )
        //     ->where('employee_code', $request->empl_id)
        //     ->where('ipcr_semester_id', $ipcr_semestral_id)
        //     ->distinct('i_p_c_r_targets.ipcr_code')
        //     ->join('individual_final_outputs', 'individual_final_outputs.ipcr_code', 'i_p_c_r_targets.ipcr_code')
        //     ->distinct('i_p_c_r_targets.ipcr_code')
        //     ->orderBy('individual_final_outputs.ipcr_code', 'ASC')
        //     ->get();
        $prescribed_period = '';
        $time_unit = '';
        $TimeRating = '';
        $accomp = IPCRTargets::select(
            'i_p_c_r_targets.ipcr_code',
            'i_p_c_r_targets.month_' . $sel_month . ' AS monthly_target',
            'i_p_c_r_targets.quantity_sem',
            'i_p_c_r_targets.ipcr_type',
            'individual_final_outputs.quantity_type',
            'individual_final_outputs.quality_error',
            'individual_final_outputs.time_range_code',
            'individual_final_outputs.time_based',
            'time_ranges.time_unit',
            'major_final_outputs.mfo_desc',
            'individual_final_outputs.success_indicator',
            DB::raw($accomp_id . ' AS id_accomp ', $accomp_id),
            'individual_final_outputs.individual_output',
            DB::raw($month . ' AS month', $month),
            DB::raw('(SELECT SUM(ipcr_daily_accomplishments.quantity) FROM ipcr_daily_accomplishments
                WHERE ipcr_daily_accomplishments.emp_code = ' . $empl_code . ' AND MONTH(ipcr_daily_accomplishments.date) = ' . $month . '
                AND ipcr_daily_accomplishments.idIPCR = i_p_c_r_targets.ipcr_code) as total_quantity'),
            DB::raw('(SELECT AVG(ipcr_daily_accomplishments.timeliness) FROM ipcr_daily_accomplishments
                WHERE ipcr_daily_accomplishments.emp_code = ' . $empl_code . ' AND MONTH(ipcr_daily_accomplishments.date) = ' . $month . '
                AND ipcr_daily_accomplishments.idIPCR = i_p_c_r_targets.ipcr_code) as ave_time'),
            DB::raw('(SELECT AVG(ipcr_daily_accomplishments.quality) FROM ipcr_daily_accomplishments
                WHERE ipcr_daily_accomplishments.emp_code = ' . $empl_code . ' AND MONTH(ipcr_daily_accomplishments.date) = ' . $month . '
                AND ipcr_daily_accomplishments.idIPCR = i_p_c_r_targets.ipcr_code) as total_quality_avg'),
            DB::raw('(SELECT SUM(ipcr_daily_accomplishments.quality) FROM ipcr_daily_accomplishments
                WHERE ipcr_daily_accomplishments.emp_code = ' . $empl_code . ' AND MONTH(ipcr_daily_accomplishments.date) = ' . $month . '
                AND ipcr_daily_accomplishments.idIPCR = i_p_c_r_targets.ipcr_code) as total_quality'),
            DB::raw("'$TimeRating' AS TimeRating"),
            DB::raw("'$prescribed_period' AS prescribed_period"),
            DB::raw("'$time_unit' AS time_unit"),

        )
            ->where('employee_code', $request->empl_id)
            ->where('ipcr_semester_id', $ipcr_semestral_id)
            ->distinct('i_p_c_r_targets.ipcr_code')
            ->join('individual_final_outputs', 'individual_final_outputs.ipcr_code', 'i_p_c_r_targets.ipcr_code')
            ->join('time_ranges', 'time_ranges.time_code', 'individual_final_outputs.time_range_code')
            ->join('major_final_outputs', 'major_final_outputs.id', 'individual_final_outputs.idmfo')
            ->distinct('i_p_c_r_targets.ipcr_code')
            ->distinct('individual_final_outputs.time_range_code')
            ->orderBy('individual_final_outputs.ipcr_code', 'ASC')
            ->get();
        foreach ($accomp as $key => $value) {
            if ($value->time_range_code > 0 && $value->time_range_code < 47) {
                if ($value->time_based == 1) {
                    $time_range5 = TimeRange::where('time_code', $value->time_range_code)->orderBY('rating', 'DESC')->get();
                    if ($value->Final_Average_Timeliness == null) {
                        $value->TimeRating = 0;
                        $value->time_unit = $time_range5[0]->time_unit;
                        $value->prescribed_period = $time_range5[0]->prescribed_period;
                    } else if ($value->Final_Average_Timeliness <= $time_range5[0]->equivalent_time_from) {
                        $value->TimeRating = 5;
                        $value->time_unit = $time_range5[0]->time_unit;
                        $value->prescribed_period = $time_range5[0]->prescribed_period;
                    } else if (
                        $value->Final_Average_Timeliness >= $time_range5[4]->equivalent_time_from
                    ) {
                        $value->TimeRating = 1;
                        $value->time_unit = $time_range5[4]->time_unit;
                        $value->prescribed_period = $time_range5[4]->prescribed_period;
                    } else if (
                        $value->Final_Average_Timeliness >= $time_range5[3]->equivalent_time_from
                    ) {
                        $value->TimeRating = 2;
                        $value->time_unit = $time_range5[3]->time_unit;
                        $value->prescribed_period = $time_range5[3]->prescribed_period;
                    } else if (
                        $value->Final_Average_Timeliness >= $time_range5[2]->equivalent_time_from
                    ) {
                        $value->TimeRating = 3;
                        $value->time_unit = $time_range5[2]->time_unit;
                        $value->prescribed_period = $time_range5[2]->prescribed_period;
                    } else if ($value->Final_Average_Timeliness >= $time_range5[1]->equivalent_time_from) {
                        $value->TimeRating = 4;
                        $value->time_unit = $time_range5[1]->time_unit;
                        $value->prescribed_period = $time_range5[1]->prescribed_period;
                    } else {
                        $value->TimeRating = 0;
                        $value->time_unit = "";
                        $value->prescribed_period = "";
                    }
                }
            }
        }
        // dd($accomp);
        return $accomp;
    }
    public function updateStatusAccomp(Request $request, $status, $acc_id)
    {
        // GET USER EMPLOYEES
        $emp = UserEmployees::where('empl_id', $request->params["employee_code"])->first();

        // VALIDATE
        $validator = Validator::make($request->params, [
            'remarks' => 'nullable|string',
            'employee_code' => 'required|string', // Adjust the validation rule as per your needs
        ]);

        // Check if the validation fails
        if ($validator->fails()) {
            // Handle validation errors here
            return response()->json(['errors' => $validator->errors()], 422); // Adjust the response as needed
        }
        // CHECK IF MONTHLY DATA EXISTS
        $data = $this->model::findOrFail($acc_id);

        // UPDATE STATUS
        $data->update([
            'status' => $status,
        ]);

        // GET MONTH NAME, SET MESSAGE, TYPE
        $monthName = Carbon::create()->month($data->month)->format('F');
        $msg = "Reviewed IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
        $tp = "review accomplishment";
        $th = "info";

        // SET AVERAGE CORE AND SUPPORT VARIABLES AND INITIAL VALUES
        $ave_core = 0;
        $ave_support = 0;

        //GET IPCR SEMESTRAL DATA AND GET IMMEDIATE AND NEXT HIGHER IDs
        $ipsem = Ipcr_Semestral::where('id', $data->ipcr_semestral_id)->first();
        $imm_id = 0;
        $nxh_id = 0;

        $imm_id = $ipsem->immediate_id;
        $nxh_id = $ipsem->next_higher;
        // REVIEW MONTHLY ACCOMPLISHMENTS
        $count = 0;
        $monthly_targ_requests = $request->params["monthly_ratings"];

        // LOOP THROUGH THE MONTHLY TARGETS MODEL, UPDATE THE SCORES IF IT IS BEING REVIEWED OR THE IMMEDIATE AND NEXT HIGHER SUPERVISOR IDs POINT TO THE SAME PERSON
        // foreach ($monthly_targ_requests as $monthly_targ_request) {
        //     $monthly_targ = MonthlyTarget::where('id', $monthly_targ_request['monthly_rating_id'])
        //         ->first();
        //     $count++;

        //     if ($status == "1" || ($imm_id == $nxh_id)) {
        //         $monthly_targ->q1 = $monthly_targ_request["q1"];
        //         $monthly_targ->q2 = $monthly_targ_request["q2"];
        //         $monthly_targ->q3 = $monthly_targ_request["q3"];
        //         $monthly_targ->e1 = $monthly_targ_request["e1"];
        //         $monthly_targ->e2 = $monthly_targ_request["e2"];
        //         $monthly_targ->e3 = $monthly_targ_request["e3"];
        //         $monthly_targ->t1 = $monthly_targ_request["t1"];
        //         $monthly_targ->save();
        //     }
        // }
        // SET VALUE OF AVERAGE CORE AND SUPPORT
        $ave_support = floatval($request->params["Average_Point_Support"]);
        $ave_core = floatval($request->params["Average_Point_Core"]);

        // FINAL APPROVE
        if ($status == "3") {
            $msg = "Final approved IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "final approve accomplishment";
            $th = "message";
        }
        // APPROVE
        if ($status == "2") {
            $msg = "Approved IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "approve accomplishment";
            $th = "message";
        }
        // RETURN
        if ($status == "-2") {
            $msg = "Returned IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "return accomplishment";
            $th = "message";
        }
        // RETURN
        if ($status == "0") {
            $msg = "Returned IPCR Accomplishment (for review) for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "return accomplishment (for review)";
            $th = "message";
        }

        // SAVE RETURN REMARKS
        $remarks = new ReturnRemarks();
        $remarks->type = $tp;
        $remarks->remarks = $request->params["remarks"];
        $remarks->ipcr_semestral_id = $data->ipcr_semestral_id;
        $remarks->ipcr_monthly_accomplishment_id = $data->id;
        $remarks->employee_code = $request->params["employee_code"];
        $remarks->acted_by = auth()->user()->username;
        $remarks->save();

        ///Saving Monthly Rqatings IF THE ACCOMPLISHMENT IS BEING REVIEWED OR THE IMMEDIATE AND NEXT HIGHER SUPERVISOR IDs POINT TO THE SAME PERSON
        if ($status == "1" || ($imm_id == $nxh_id)) {

            $num_rating = round((floatval($ave_core) * .7) + (floatval($ave_support) * .3), 2);
            $adj_rating = $this->getAdj($num_rating);
            $morat = new MonthlyAccomplishmentRating();
            $morat->cats_number = $request->params["employee_code"];
            $morat->first_name = $emp->first_name;
            $morat->last_name = $emp->last_name;
            $morat->middle_name = $emp->middle_name;
            $morat->month = $data->month;
            $morat->numerical_rating = $num_rating;
            $morat->adjectival_rating = $adj_rating;
            $morat->year = $data->year;
            $morat->sem = $ipsem->sem;
            $morat->ipcr_sem_id = $data->ipcr_semestral_id;
            $morat->ave_core = $ave_core;
            $morat->ave_support = $ave_support;
            $morat->remarks = $request->params["remarks"];
            $morat->save();
        }

        // REDIRECT TO THE APPROVE/REVIEW ACCOMPLISHMENTS PAGE
        return redirect('/approve/accomplishments')
            ->with($th, $msg);
    }
    // SAVING SCORES
    public function saveScoresMain(Request $request)
    {
        // $monthlyRatings = json_decode($request->monthly_ratings, true);
        $monthlyRatings = $request->input('params.monthly_ratings');
        // dd($monthlyRatings, $request->monthly_ratings, $monthlyRatings2);
        DB::transaction(function () use ($monthlyRatings) {
            foreach ($monthlyRatings as $rating) {
                MonthlyTarget::where('id', $rating['monthly_rating_id'])
                    ->update([
                        'q1' => $rating['q1'],
                        'q2' => $rating['q2'],
                        'q3' => $rating['q3'],
                        'e1' => $rating['e1'],
                        'e2' => $rating['e2'],
                        'e3' => $rating['e3'],
                        't1' => $rating['t1'],
                    ]);
            }
        });
    }
    public function saveScores(Request $request, $status, $acc_id)
    {
        $this->saveScoresMain($request);
        return redirect()->back()->with('message', 'Updated successfully!');
    }
    public function updateStatusAccomp2(Request $request, $status, $acc_id)
    {
        // dd($request);
        // SAVING SCORES
        $this->saveScoresMain($request);
        // GET USER EMPLOYEES
        $emp = UserEmployees::where('empl_id', $request->params["employee_code"])->first();

        // VALIDATE
        $validator = Validator::make($request->params, [
            'remarks' => 'nullable|string',
            'employee_code' => 'required|string', // Adjust the validation rule as per your needs
        ]);

        // Check if the validation fails
        if ($validator->fails()) {
            // Handle validation errors here
            return response()->json(['errors' => $validator->errors()], 422); // Adjust the response as needed
        }
        // CHECK IF MONTHLY DATA EXISTS
        $data = $this->model::findOrFail($acc_id);

        // UPDATE STATUS
        $data->update([
            'status' => $status,
        ]);

        // GET MONTH NAME, SET MESSAGE, TYPE
        $monthName = Carbon::create()->month($data->month)->format('F');
        $msg = "Reviewed IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
        $tp = "review accomplishment";
        $th = "info";

        // SET AVERAGE CORE AND SUPPORT VARIABLES AND INITIAL VALUES
        $ave_core = 0;
        $ave_support = 0;

        //GET IPCR SEMESTRAL DATA AND GET IMMEDIATE AND NEXT HIGHER IDs
        $ipsem = Ipcr_Semestral::where('id', $data->ipcr_semestral_id)->first();
        $imm_id = 0;
        $nxh_id = 0;

        $imm_id = $ipsem->immediate_id;
        $nxh_id = $ipsem->next_higher;
        // REVIEW MONTHLY ACCOMPLISHMENTS
        $count = 0;
        $monthly_targ_requests = $request->params["monthly_ratings"];

        // LOOP THROUGH THE MONTHLY TARGETS MODEL, UPDATE THE SCORES IF IT IS BEING REVIEWED OR THE IMMEDIATE AND NEXT HIGHER SUPERVISOR IDs POINT TO THE SAME PERSON
        // foreach ($monthly_targ_requests as $monthly_targ_request) {
        //     $monthly_targ = MonthlyTarget::where('id', $monthly_targ_request['monthly_rating_id'])
        //         ->first();
        //     $count++;

        //     if ($status == "1" || ($imm_id == $nxh_id)) {
        //         $monthly_targ->q1 = $monthly_targ_request["q1"];
        //         $monthly_targ->q2 = $monthly_targ_request["q2"];
        //         $monthly_targ->q3 = $monthly_targ_request["q3"];
        //         $monthly_targ->e1 = $monthly_targ_request["e1"];
        //         $monthly_targ->e2 = $monthly_targ_request["e2"];
        //         $monthly_targ->e3 = $monthly_targ_request["e3"];
        //         $monthly_targ->t1 = $monthly_targ_request["t1"];
        //         $monthly_targ->save();
        //     }
        // }
        // SET VALUE OF AVERAGE CORE AND SUPPORT
        $ave_support = floatval($request->params["Average_Point_Support"]);
        $ave_core = floatval($request->params["Average_Point_Core"]);

        // FINAL APPROVE
        if ($status == "3") {
            $msg = "Final approved IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "final approve accomplishment";
            $th = "message";
        }
        // APPROVE
        if ($status == "2") {
            $msg = "Approved IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "approve accomplishment";
            $th = "message";
        }
        // RETURN
        if ($status == "-2") {
            $msg = "Returned IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "return accomplishment";
            $th = "message";
        }
        // RETURN
        if ($status == "0") {
            $msg = "Returned IPCR Accomplishment (for review) for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "return accomplishment (for review)";
            $th = "message";
        }

        // SAVE RETURN REMARKS
        $remarks = new ReturnRemarks();
        $remarks->type = $tp;
        $remarks->remarks = $request->params["remarks"];
        $remarks->ipcr_semestral_id = $data->ipcr_semestral_id;
        $remarks->ipcr_monthly_accomplishment_id = $data->id;
        $remarks->employee_code = $request->params["employee_code"];
        $remarks->acted_by = auth()->user()->username;
        $remarks->save();

        ///Saving Monthly Rqatings IF THE ACCOMPLISHMENT IS BEING REVIEWED OR THE IMMEDIATE AND NEXT HIGHER SUPERVISOR IDs POINT TO THE SAME PERSON
        if ($status == "1" || ($imm_id == $nxh_id)) {

            $num_rating = round((floatval($ave_core) * .7) + (floatval($ave_support) * .3), 2);
            $adj_rating = $this->getAdj($num_rating);
            $morat = new MonthlyAccomplishmentRating();
            $morat->cats_number = $request->params["employee_code"];
            $morat->first_name = $emp->first_name;
            $morat->last_name = $emp->last_name;
            $morat->middle_name = $emp->middle_name;
            $morat->month = $data->month;
            $morat->numerical_rating = $num_rating;
            $morat->adjectival_rating = $adj_rating;
            $morat->year = $data->year;
            $morat->sem = $ipsem->sem;
            $morat->ipcr_sem_id = $data->ipcr_semestral_id;
            $morat->ave_core = $ave_core;
            $morat->ave_support = $ave_support;
            $morat->remarks = $request->params["remarks"];
            $morat->save();
        }

        // REDIRECT TO THE APPROVE/REVIEW ACCOMPLISHMENTS PAGE
        return redirect('/approve/accomplishments')
            ->with($th, $msg);
    }
    public function insidetheloop()
    {
        // $val_q1 = $monthly_targ_request["q1"];
        // $val_q2 = $monthly_targ_request["q2"];
        // $val_q3 = $monthly_targ_request["q3"];
        // $val_e1 = $monthly_targ_request["e1"];
        // $val_e2 = $monthly_targ_request["e2"];
        // $val_e3 = $monthly_targ_request["e3"];
        // $val_t1 = $monthly_targ_request["t1"];

        // //GET THE AVERAGE SCORE OF THE LOOP
        // $loop_ave += ($val_q1 + $val_q2 + $val_q3);
        // if ($monthly_targ_request["efficiency1"] == 'Yes') {
        //     $loop_ave += $val_e1;
        //     $loop_count += 1;
        // }
        // if ($monthly_targ_request["efficiency2"] == 'Yes') {
        //     $loop_ave += $val_e2;
        //     $loop_count += 1;
        // }
        // if ($monthly_targ_request["efficiency3"] == 'Yes') {
        //     $loop_ave += $val_e3;
        //     $loop_count += 1;
        // }
        // if ($monthly_targ_request["timeliness"] == 'Yes') {
        //     $loop_ave += $val_t1;
        //     $loop_count += 1;
        // }
        // $loop_ave = $loop_ave / $loop_count;
        // if ($monthly_targ_request["type"] == 'Core Function') {
        //     $ave_core += $loop_ave;
        // }
        // if ($monthly_targ_request["type"] == 'Support Function') {
        //     $ave_support += $loop_ave;
        // }
    }
    public function updateStatusAccompReturn(Request $request, $status, $acc_id)
    {
        // dd($request->params["core_support"]["ave_core"]);
        $emp = UserEmployees::where('empl_id', $request->params["employee_code"])->first();
        // dd($emp);
        // dd($request->params["employee_code"]);

        // $morat->ave_support
        // dd('status: ' . $status . ' sem_id:' . $acc_id);

        $validator = Validator::make($request->params, [
            'remarks' => 'nullable|string',
            'employee_code' => 'required|string', // Adjust the validation rule as per your needs
        ]);

        // Check if the validation fails
        if ($validator->fails()) {
            // Handle validation errors here
            return response()->json(['errors' => $validator->errors()], 422); // Adjust the response as needed
        }
        // $data = $this->model::findOrFail($acc_id);

        // $data->update([
        //     'status' => $status,
        // ]);
        // dd($request);
        $data = MonthlyAccomplishment::findOrFail($acc_id);
        $monthName = Carbon::create()->month($data->month)->format('F');
        $stt = $status;
        // dd($st)
        $msg = "Reviewed IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
        $tp = "review accomplishment";
        $th = "info";
        if ($status == "-3") {
            // dd($request);
            if ($request->params['user_id'] == $request->params['immediate_id']) {
                // dd("immediate");
                $stt = "0";
                $th = "message";
                $msg = "Recalled IPCR Target (for immediate)! for the month of " . $monthName . " year " . $data->year . "!";
                $tp = "Recalled IPCR Target (for immediate)!";
            } else {
                // dd("next higher");
                $th = "message";
                $stt = "1";
                $tp = "Recalled IPCR Target (for approver)!";
                $msg = "Recalled IPCR Target (for approver)for the month of " . $monthName . " year " . $data->year . "!";
            }
        }
        $data->update([
            'status' => $stt
        ]);


        // dd($data->ipcr_semestral_id);
        // $ipcr_sem_list = Ipcr_Semestral::where('id', $data->ipcr_semestral_id)->first();
        // dd($ipcr_sem_list);

        if ($status == "3") {
            $msg = "Final approved IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "final approve accomplishment";

            $th = "message";
        }
        if ($status == "2") {
            $msg = "Approved IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "approve accomplishment";
            $th = "message";
        }
        if ($status == "-2") {
            $msg = "Returned IPCR Accomplishment for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "return accomplishment";
            $th = "message";
        }
        // RETURN
        if ($status == "0") {
            $msg = "Returned IPCR Accomplishment (for review) for the month of " . $monthName . " year " . $data->year . "!";
            $tp = "return accomplishment (for review)";
            $th = "message";
        }
        $by = auth()->user()->username;
        $remarks = new ReturnRemarks();
        $remarks->type = $tp;
        // ' (returned from acted by ' . $by . ')'
        $remarks->remarks = $request->params["remarks"];
        $remarks->ipcr_semestral_id = $data->ipcr_semestral_id;
        $remarks->ipcr_monthly_accomplishment_id = $data->id;
        $remarks->employee_code = $request->params["employee_code"];
        $remarks->acted_by = auth()->user()->username;
        $remarks->save();

        // dd($status);
        ///Saving Monthly Rqatings


        return redirect('/acted/particulars/accomp/lishments/monthly')
            ->with($th, $msg);
    }

    public function api_kobo()
    {
        $apiToken = env('4f9297d58684fb2784df4eee1c603d3e4f8fdc4e');
        // $baseUrl = 'https://kobo.humanitarianresponse.info/api/v1/';
        $baseUrl = 'https://eu.kobotoolbox.org/api/v2/';
        $client = new Client();

        // Example: Fetch a list of surveys
        $response = $client->get($baseUrl . 'surveys', [
            'headers' => [
                'Authorization' => 'Token ' . $apiToken,
            ],
        ]);

        $data = json_decode($response->getBody());

        // Process the retrieved data as needed

        return view($data);
    }
    public function getAdj($num)
    {
        $no = floatval($num);
        // $adj = "";
        if ($no >= 4.51) {
            return "Outstanding";
        } else if ($no >= 3.51) {
            return "Very Satisfactory";
        } else if ($no >= 2.51) {
            return "Satisfactory";
        } else if ($no >= 1.51) {
            return "Unsatisfactory";
        } else {
            return "Poor";
        }
        // return $adj;
    }
    //UPDATING SCORE PER CLICK
    public function monthly_update_score(Request $request)
    {
        // dd($request);
        // dd($request->params['monthly_target_id']);
        $column = $request->params['column'];
        $score = $request->params['score'];
        $monthly_target_id = $request->params['monthly_target_id'];
        $employee_code = $request->params['employee_code'];
        // dd($column . " - " . $score . " - " . $monthly_target_id . " - " . $employee_code);
        $monthlyTarget = MonthlyTarget::find($monthly_target_id);
        // dd($monthlyTarget);
        if ($monthlyTarget) {
            // Update the specific column with the provided score value
            $monthlyTarget->$column = $score;

            // Save the updated record
            $monthlyTarget->save();
            // dd($monthlyTarget);
            return back();
            // ->with('message', 'Column updated successfully.')
        } else {
            return back();
            // ->with('error', 'MonthlyTarget not found.')
        }
        // $mo_targ = MonthlyTarget::where('id', '')
        // $emp_type = employee_division_head()
    }
    //FOR REFERENCE ONLY
    public function approve_monthly_backup(Request $request)
    {
        $empl_code = auth()->user()->username;
        // dd($empl_code);
        $accomp_review = $this->ipcr_sem
            ->select(
                'ipcr__semestrals.id AS id',
                'ipcr__semestrals.status AS status',
                'ipcr__semestrals.year AS year',
                'ipcr__semestrals.sem AS sem',
                'ipcr__semestrals.department AS department',
                'ipcr__semestrals.pg_dept_head',
                'ipcr__semestrals.division_name',
                'user_employees.employee_name',
                'user_employees.empl_id',
                'user_employees.position_long_title',
                'user_employees.department_code',
                'user_employees.employment_type_descr',
                'user_employees.division_code',
                'ipcr__semestrals.immediate_id',
                'ipcr__semestrals.next_higher',
                'ipcr_monthly_accomplishments.id AS id_accomp',
                'ipcr_monthly_accomplishments.month AS a_month',
                'ipcr_monthly_accomplishments.year AS a_year',
                'ipcr_monthly_accomplishments.status AS a_status'
            )
            ->with(
                'userEmployee',
                'userEmployee.immediate',
                'userEmployee.next_higher'
            )
            ->where('ipcr_monthly_accomplishments.status', '0')
            ->where('ipcr__semestrals.immediate_id', $empl_code)
            ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
            ->join('ipcr_monthly_accomplishments', 'ipcr_monthly_accomplishments.ipcr_semestral_id', 'ipcr__semestrals.id')
            ->distinct('ipcr_monthly_accomplishments.id')
            ->get()->map(function ($item) {
                //office, division, immediate, next_higher, sem, year, idsemestral, period,
                // $of = "";
                $imm = "";
                $next = "";
                // $div = "";
                //SUFFIXES AND POSTFIXES
                $suff_imm = "";
                $post_imm = "";

                $suff_next = "";
                $post_next = "";

                //EMPLOYEE SPECIAL DEPARTMENTS
                // $esd = EmployeeSpecialDepartment::where('employee_code', $item->empl_id)->first();
                // if ($esd) {
                //     if ($esd->department_code) {
                //         // $office = FFUNCCOD::where('department_code', $esd->department_code)->first();
                //         $of = Office::where('department_code', $esd->department_code)->first();
                //     } else {
                //         // $office = FFUNCCOD::where('department_code', $item->department_code)->first();
                //         $of = Office::where('department_code', $item->department_code)->first();
                //     }

                //     if ($esd->pgdh_cats) {

                //         $pgHead = UserEmployees::where('empl_id', $esd->pgdh_cats)->first();
                //     } else {

                //         $pgHead = UserEmployees::where('empl_id', $of->empl_id)->first();
                //     }
                // } else {
                //     $of = FFUNCCOD::where('department_code', $item->department_code)->first();
                //     $dept = Office::where('department_code', $item->department_code)->first();
                //     $pgHead = UserEmployees::where('empl_id', $dept->empl_id)->first();
                // }
                // // $of = FFUNCCOD::where('department_code', $item->department_code)->first();
                // if ($of) {
                //     $off = $of->FFUNCTION;
                // }

                // dd($off);
                $imm_emp = UserEmployees::where('empl_id', $item->immediate_id)->first();
                if ($imm_emp) {
                    if ($imm_emp->suffix_name) {
                        $suff_imm = ', ' . $imm_emp->suffix_name;
                    }
                    if ($imm_emp->postfix_name) {
                        $post_imm = ', ' . $imm_emp->postfix_name;
                    }
                    $imm = $imm_emp->first_name . ' ' . $imm_emp->last_name . '' . $suff_imm . '' . $post_imm;
                }


                $nx = UserEmployees::where('empl_id', $item->next_higher)->first();
                if ($nx) {
                    if ($nx->suffix_name) {
                        $suff_next = ', ' . $nx->suffix_name;
                    }
                    if ($nx->postfix_name) {
                        $post_next = ', ' . $nx->postfix_name;
                    }
                    $next = $nx->first_name . ' ' . $nx->last_name . '' . $suff_next . '' . $post_next;
                }


                // $dv = Division::where('division_code', $item->division_code)->first();
                // if ($dv) {
                //     $div = $dv->division_name1;
                // }
                // $suff = "";
                // $post = "";
                // $mn = "";
                // if (
                //     $pgHead->suffix_name != ''
                // ) {
                //     $suff = ', ' . $pgHead->suffix_name;
                // }
                // if (
                //     $pgHead->postfix_name != ''
                // ) {
                //     $post = ', ' . $pgHead->postfix_name;
                // }
                // if (
                //     $pgHead->middle_name != ''
                // ) {
                //     $mn = $pgHead->middle_name[0] . '. ';
                // }
                // $pgHead = $pgHead->first_name . ' ' . $mn  . $pgHead->last_name . '' . $suff . '' . $post;
                return [
                    'id' => $item->id,
                    'status' => $item->status,
                    'year' => $item->year,
                    'sem' => $item->sem,
                    'employee_name' => $item->UserEmployee->employee_name,
                    'empl_id' => $item->empl_id,
                    'position' => $item->position_long_title,
                    'office' => $item->department,
                    'division' => $item->division_name,
                    'immediate' => $imm,
                    'next_higher' => $next,
                    'accomp_id' => $item->id_accomp,
                    'month' => $item->a_month,
                    'a_year' => $item->a_year,
                    'a_status' => $item->a_status,
                    'employment_type_descr' => $item->employment_type_descr,
                    'pgHead' => $item->pg_dept_head
                ];
            });
        // dd($accomp_review);
        // $accomp_approve = $this->ipcr_sem
        //     ->select(
        //         'ipcr__semestrals.id AS id',
        //         'ipcr__semestrals.status AS status',
        //         'ipcr__semestrals.year AS year',
        //         'ipcr__semestrals.sem AS sem',
        //         'ipcr__semestrals.department AS department',
        //         'ipcr__semestrals.pg_dept_head',
        //         'ipcr__semestrals.division_name',
        //         'user_employees.employee_name',
        //         'user_employees.empl_id',
        //         'user_employees.position_long_title',
        //         'user_employees.department_code',
        //         'user_employees.employment_type_descr',
        //         'user_employees.division_code',
        //         'ipcr__semestrals.immediate_id',
        //         'ipcr__semestrals.next_higher',
        //         'ipcr_monthly_accomplishments.id AS id_accomp',
        //         'ipcr_monthly_accomplishments.month AS a_month',
        //         'ipcr_monthly_accomplishments.year AS a_year',
        //         'ipcr_monthly_accomplishments.status AS a_status'
        //     )
        //     ->where('ipcr_monthly_accomplishments.status', '>', '0')
        //     ->where('ipcr__semestrals.next_higher', $empl_code)
        //     ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
        //     ->join('ipcr_monthly_accomplishments', 'ipcr_monthly_accomplishments.ipcr_semestral_id', 'ipcr__semestrals.id')
        //     ->distinct('ipcr_monthly_accomplishments.id')
        //     ->get()->map(function ($item) {
        //         // $of = "";
        //         $imm = "";
        //         $next = "";
        //         // $div = "";

        //         //SUFFIXES AND POSTFIXES
        //         $suff_imm = "";
        //         $post_imm = "";

        //         $suff_next = "";
        //         $post_next = "";

        //         //EMPLOYEE SPECIAL DEPARTMENTS
        //         // $esd = EmployeeSpecialDepartment::where('employee_code', $item->empl_id)->first();
        //         // if ($esd) {
        //         //     if ($esd->department_code) {
        //         //         // $office = FFUNCCOD::where('department_code', $esd->department_code)->first();
        //         //         $of = Office::where('department_code', $esd->department_code)->first();
        //         //     } else {
        //         //         // $office = FFUNCCOD::where('department_code', $item->department_code)->first();
        //         //         $of = Office::where('department_code', $item->department_code)->first();
        //         //     }

        //         //     if ($esd->pgdh_cats) {

        //         //         $pgHead = UserEmployees::where('empl_id', $esd->pgdh_cats)->first();
        //         //     } else {

        //         //         $pgHead = UserEmployees::where('empl_id', $of->empl_id)->first();
        //         //     }
        //         // } else {
        //         //     $of = FFUNCCOD::where('department_code', $item->department_code)->first();
        //         //     $dept = Office::where('department_code', $item->department_code)->first();
        //         //     $pgHead = UserEmployees::where('empl_id', $dept->empl_id)->first();
        //         // }
        //         // // $of = FFUNCCOD::where('department_code', $item->department_code)->first();
        //         // // dd($of);
        //         // if ($of) {
        //         //     $off = $of->office;
        //         // }



        //         // dd($off);
        //         $imm_emp = UserEmployees::where('empl_id', $item->immediate_id)->first();
        //         if ($imm_emp) {
        //             if ($imm_emp->suffix_name) {
        //                 $suff_imm = ', ' . $imm_emp->suffix_name;
        //             }
        //             if ($imm_emp->postfix_name) {
        //                 $post_imm = ', ' . $imm_emp->postfix_name;
        //             }
        //             $imm = $imm_emp->first_name . ' ' . $imm_emp->last_name . '' . $suff_imm . '' . $post_imm;
        //         }


        //         $nx = UserEmployees::where('empl_id', $item->next_higher)->first();
        //         if ($nx) {
        //             if ($nx->suffix_name) {
        //                 $suff_next = ', ' . $nx->suffix_name;
        //             }
        //             if ($nx->postfix_name) {
        //                 $post_next = ', ' . $nx->postfix_name;
        //             }
        //             $next = $nx->first_name . ' ' . $nx->last_name . '' . $suff_next . '' . $post_next;
        //         }


        //         // $dv = Division::where('division_code', $item->division_code)->first();
        //         // if ($dv) {
        //         //     $div = $dv->division_name1;
        //         // }


        //         return [
        //             'id' => $item->id,
        //             'status' => $item->status,
        //             'year' => $item->year,
        //             'sem' => $item->sem,
        //             'employee_name' => $item->employee_name,
        //             'empl_id' => $item->empl_id,
        //             'position' => $item->position_long_title,
        //             'office' => $item->department,
        //             'division' => $item->division_name,
        //             'immediate' => $imm,
        //             'next_higher' => $next,
        //             'accomp_id' => $item->id_accomp,
        //             'month' => $item->a_month,
        //             'a_year' => $item->a_year,
        //             'a_status' => $item->a_status,
        //             'employment_type_descr' => $item->employment_type_descr,
        //             'pgHead' => $item->pg_dept_head
        //         ];
        //     });
        // dd($accomp_approve);
        $my_data = UserEmployees::where('empl_id', auth()->user()->username)->first();
        // dd(auth()->user());
        $is_pghead = $my_data->is_pghead;


        // $accomplished = $accomp_review->concat($accomp_approve);

        // dd($accomplishments);
        // if ($is_pghead == "1") {
        //     $accomp_final = $this->ipcr_sem
        //         ->select(
        //             'ipcr__semestrals.id AS id',
        //             'ipcr__semestrals.status AS status',
        //             'ipcr__semestrals.year AS year',
        //             'ipcr__semestrals.sem AS sem',
        //             'user_employees.employee_name',
        //             'user_employees.empl_id',
        //             'user_employees.position_long_title',
        //             'user_employees.department_code',
        //             'user_employees.employment_type_descr',
        //             'user_employees.division_code',
        //             'ipcr__semestrals.immediate_id',
        //             'ipcr__semestrals.next_higher',
        //             'ipcr_monthly_accomplishments.id AS id_accomp',
        //             'ipcr_monthly_accomplishments.month AS a_month',
        //             'ipcr_monthly_accomplishments.year AS a_year',
        //             'ipcr_monthly_accomplishments.status AS a_status'
        //         )
        //         ->where('ipcr_monthly_accomplishments.status', '2')
        //         ->where('user_employees.department_code', auth()->user()->department_code)
        //         ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
        //         ->join('ipcr_monthly_accomplishments', 'ipcr_monthly_accomplishments.ipcr_semestral_id', 'ipcr__semestrals.id')
        //         ->distinct('ipcr_monthly_accomplishments.id')
        //         ->get()->map(function ($item) {
        //             $of = "";
        //             $imm = "";
        //             $next = "";
        //             $div = "";
        //             $of = FFUNCCOD::where('department_code', $item->department_code)->first();
        //             if ($of) {
        //                 $off = $of->FFUNCTION;
        //             }

        //             //SUFFIXES AND POSTFIXES
        //             $suff_imm = "";
        //             $post_imm = "";

        //             $suff_next = "";
        //             $post_next = "";
        //             // dd($off);
        //             $imm_emp = UserEmployees::where('empl_id', $item->immediate_id)->first();
        //             if ($imm_emp) {
        //                 if ($imm_emp->suffix_name) {
        //                     $suff_imm = ', ' . $imm_emp->suffix_name;
        //                 }
        //                 if ($imm_emp->postfix_name) {
        //                     $post_imm = ', ' . $imm_emp->postfix_name;
        //                 }
        //                 $imm = $imm_emp->first_name . ' ' . $imm_emp->last_name . '' . $suff_imm . '' . $post_imm;
        //             }


        //             $nx = UserEmployees::where('empl_id', $item->next_higher)->first();
        //             if ($nx) {
        //                 if ($nx->suffix_name) {
        //                     $suff_next = ', ' . $nx->suffix_name;
        //                 }
        //                 if ($nx->postfix_name) {
        //                     $post_next = ', ' . $nx->postfix_name;
        //                 }
        //                 $next = $nx->first_name . ' ' . $nx->last_name . '' . $suff_next . '' . $post_next;
        //             }


        //             $dv = Division::where('division_code', $item->division_code)->first();
        //             if ($dv) {
        //                 $div = $dv->division_name1;
        //             }

        //             return [
        //                 'id' => $item->id,
        //                 'status' => $item->status,
        //                 'year' => $item->year,
        //                 'sem' => $item->sem,
        //                 'employee_name' => $item->employee_name,
        //                 'empl_id' => $item->empl_id,
        //                 'position' => $item->position_long_title,
        //                 'office' => $off,
        //                 'division' => $div,
        //                 'immediate' => $imm,
        //                 'next_higher' => $next,
        //                 'accomp_id' => $item->id_accomp,
        //                 'month' => $item->a_month,
        //                 'a_year' => $item->a_year,
        //                 'a_status' => $item->a_status,
        //                 'employment_type_descr' => $item->employment_type_descr
        //             ];
        //         });
        //     $accomplished = $accomplished->concat($accomp_final);
        //     // dd($accomplished);
        // }
        // Paginate the merged collection
        // $perPage = 10; // Set the number of items per page here
        // $page = request()->get('page', 1); // Get the current page number from the request

        // $accomplishments = new LengthAwarePaginator(
        //     $accomplished->forPage($page, $perPage),
        //     $accomplished->count(),
        //     $perPage,
        //     $page,
        //     ['path' => request()->url()] // Use the current URL as the path
        // );
        // dd($accomplishments);
        $emp = UserEmployees::where('empl_id', auth()->user()->username)
            ->first();
        $dept = Office::where('department_code', $emp->department_code)->first();
        $pgHead = UserEmployees::where('empl_id', $dept->empl_id)->first();
        $pgHead = $pgHead->first_name . ' ' . $pgHead->middle_name[0] . '. ' . $pgHead->last_name;

        return inertia(
            'IPCR/Review_Accomplishments/Index',
            [
                'accomplishments' => $accomplishments,
                "pghead" => $pgHead
            ]
        );
    }
}
