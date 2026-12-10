<?php

namespace App\Http\Controllers;

use App\Models\Ipcr_Semestral;
use App\Models\IPCRTargets;
use App\Models\ProbationaryTemporaryEmployees;
use App\Models\ReturnRemarks;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ReviewApproveController extends Controller
{
    protected $ipcr_sem, $return_remarks;
    public function __construct(Ipcr_Semestral $ipcr_sem, ReturnRemarks $return_remarks)
    {
        $this->ipcr_sem = $ipcr_sem;
        $this->return_remarks = $return_remarks;
    }
    public function index(Request $request)
    {

        // dd(auth()->user());
        // dd(DB::connection()->getDatabaseName());
        $empl_code = auth()->user()->username;
        // dd($empl_code);
        $targets_review = $this->ipcr_sem
            ->with([
                'userEmployee',
                'probationaryTemporaryEmployee'
            ])
            ->select(
                'ipcr__semestrals.id AS id',
                DB::raw('NULL as id_target'),
                'ipcr__semestrals.status AS status',
                'ipcr__semestrals.year AS year',
                'ipcr__semestrals.sem AS sem',
                'user_employees.employee_name',
                'user_employees.empl_id',
                'user_employees.position_long_title',
                DB::raw('NULL as is_additional_target'),
                DB::raw('NULL as target_status'),
                DB::raw('NULL as individual_final_output_id'),
                DB::raw('NULL as individual_output'),
                DB::raw('NULL as performance_measure'),
                'ipcr__semestrals.prob_type',
                'ipcr__semestrals.immediate_id',
                'ipcr__semestrals.next_higher',
                DB::raw('"semestral" AS type')
            )
            ->where('status', '0')
            ->where('ipcr__semestrals.year', '>=', 2025)
            ->where('ipcr__semestrals.immediate_id', $empl_code)
            ->whereNull('deleted_at')
            ->when($request->search, function ($query, $searchItem) {
                $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
            })
            ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'ipcr_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'ipcr_targets.is_additional_target',
                    'ipcr_targets.status AS target_status',
                    'ipcr_targets.individual_final_output_id',
                    'individual_final_outputs.individual_output',
                    'individual_final_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"ipcr" AS type')
                )->with([
                    'userEmployee',
                    'probationaryTemporaryEmployee'
                ])
                    ->leftJoin('ipcr_targets', 'ipcr__semestrals.id', '=', 'ipcr_targets.ipcr_semestral_id')
                    ->leftJoin('individual_final_outputs', 'individual_final_outputs.id', 'ipcr_targets.individual_final_output_id')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('ipcr_targets.is_additional_target', 1)
                    ->where('ipcr_targets.status', '0')
                    ->whereNull('ipcr_targets.deleted_at')
                    ->where('ipcr__semestrals.immediate_id', $empl_code)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })

            )
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'dpcr_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'dpcr_targets.is_additional_target',
                    'dpcr_targets.status AS target_status',
                    'dpcr_targets.idDPCR AS individual_final_output_id',
                    'division_outputs.output AS individual_output',
                    'division_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"dpcr" AS type')
                )->with([
                    'userEmployee',
                    'probationaryTemporaryEmployee'
                ])
                    ->leftJoin('dpcr_targets', 'ipcr__semestrals.id', '=', 'dpcr_targets.ipcr_semestral_id')
                    ->leftJoin('division_outputs', 'division_outputs.id', 'dpcr_targets.idDPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('dpcr_targets.is_additional_target', 1)
                    ->where('dpcr_targets.status', '0')
                    ->whereNull('dpcr_targets.deleted_at')
                    ->where('ipcr__semestrals.immediate_id', $empl_code)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })

            )
            // IPCR for Hospital Employees
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'individual_final_outputs.individual_output',
                    'individual_final_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )->with([
                    'userEmployee',
                    'probationaryTemporaryEmployee'
                ])
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('individual_final_outputs', 'individual_final_outputs.id', 'hospital_targets.idIPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '0')
                    ->whereNull('hospital_targets.deleted_at')
                    ->where('ipcr__semestrals.immediate_id', $empl_code)
                    ->where('idIPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })

            )
            // HOSPITAL HIPCR
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'hospital_individual_outputs.output AS individual_output',
                    'hospital_individual_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )->with([
                    'userEmployee',
                    'probationaryTemporaryEmployee'
                ])
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('hospital_individual_outputs', 'hospital_individual_outputs.id', 'hospital_targets.idHIPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '0')
                    ->where('ipcr__semestrals.immediate_id', $empl_code)
                    ->where('idHIPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })

            )
            // HOSPITAL SPCR
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'hospital_section_outputs.output AS individual_output',
                    'hospital_section_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )->with([
                    'userEmployee',
                    'probationaryTemporaryEmployee'
                ])
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('hospital_section_outputs', 'hospital_section_outputs.id', 'hospital_targets.idHSPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '0')
                    ->where('ipcr__semestrals.immediate_id', $empl_code)
                    ->where('idHSPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })

            )
            // DPCR for Hospital Employees
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'division_outputs.output AS individual_output',
                    'division_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )->with([
                    'userEmployee',
                    'probationaryTemporaryEmployee'
                ])
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('division_outputs', 'division_outputs.id', 'hospital_targets.idDPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '0')
                    ->where('ipcr__semestrals.immediate_id', $empl_code)
                    ->where('idDPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })
            )
            // HOSPITAL HDPCR
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'hospital_division_outputs.output AS individual_output',
                    'hospital_division_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )->with([
                    'userEmployee',
                    'probationaryTemporaryEmployee'
                ])
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('hospital_division_outputs', 'hospital_division_outputs.id', 'hospital_targets.idHDPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '0')
                    ->where('ipcr__semestrals.immediate_id', $empl_code)
                    ->where('idHDPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })
            )
            // HOSPITAL HPCR
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'hospital_outputs.output AS individual_output',
                    'hospital_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )->with([
                    'userEmployee',
                    'probationaryTemporaryEmployee'
                ])
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('hospital_outputs', 'hospital_outputs.id', 'hospital_targets.idHPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '0')
                    ->where('ipcr__semestrals.immediate_id', $empl_code)
                    ->where('idHPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })
            )
            ->distinct('ipcr_semestrals.id')
            ->get()->map(function ($item) {
                // ->with(['userEmployee',
                //     'probationaryTemporaryEmployee'
                // ])
                // dd($item);
                return [
                    'is_div_head' => employee_division_head($item->empl_id),
                    'id' => $item->id,
                    'id_target' => $item->id_target,
                    'status' => $item->status,
                    'year' => $item->year,
                    'sem' => $item->sem,
                    'employee_name' => $item->employee_name,
                    'empl_id' => $item->empl_id,
                    'employee_position' => $item->position_long_title,
                    'is_additional_target' => $item->is_additional_target,
                    'target_status' => $item->target_status,
                    'ipcr_code' => $item->ipcr_code,
                    'individual_output' => $item->individual_output,
                    'performance_measure' => $item->performance_measure,
                    'immediate_id' => $item->immediate_id,
                    'next_higher' => $item->next_higher,
                    'type' => $item->type,
                    'probationaryTemporaryEmployee' => $item->probationaryTemporaryEmployee,
                    'prob_type' => $item->prob_type,
                ];
            });
        // dd($targets_review);
        $targets_approve = $this->ipcr_sem
            ->with(['userEmployee'])
            ->select(
                'ipcr__semestrals.id AS id',
                DB::raw('NULL as id_target'),
                'ipcr__semestrals.status AS status',
                'ipcr__semestrals.year AS year',
                'ipcr__semestrals.sem AS sem',
                'user_employees.employee_name',
                'user_employees.empl_id',
                'user_employees.position_long_title',
                DB::raw('NULL as is_additional_target'),
                DB::raw('NULL as target_status'),
                DB::raw('NULL as individual_final_output_id'),
                DB::raw('NULL as individual_output'),
                DB::raw('NULL as performance_measure'),
                'prob_type',
                'ipcr__semestrals.immediate_id',
                'ipcr__semestrals.next_higher',
                DB::raw('"semestral" AS type')
            )
            ->where(function ($query) {
                $query->where('status', 1);
                // ->orWhere('status', 2);
            })
            ->where('ipcr__semestrals.next_higher', $empl_code)
            ->when($request->search, function ($query, $searchItem) {
                $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
            })
            ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
            ->distinct('ipcr_semestrals.id')
            ->union(

                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'ipcr_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'ipcr_targets.is_additional_target',
                    'ipcr_targets.status AS target_status',
                    'ipcr_targets.individual_final_output_id',
                    'individual_final_outputs.individual_output',
                    'individual_final_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"ipcr" AS type')
                )
                    ->leftJoin('ipcr_targets', 'ipcr__semestrals.id', '=', 'ipcr_targets.ipcr_semestral_id')
                    ->leftJoin('individual_final_outputs', 'individual_final_outputs.id', 'ipcr_targets.individual_final_output_id')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('ipcr_targets.is_additional_target', 1)
                    ->where('ipcr_targets.status', '1')
                    ->where('ipcr__semestrals.next_higher', $empl_code)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })
                // Ipcr_Semestral::select(
                //     'ipcr__semestrals.id AS id',
                //     'i_p_c_r_targets.id as id_target',
                //     'ipcr__semestrals.status AS status',
                //     'ipcr__semestrals.year AS year',
                //     'ipcr__semestrals.sem AS sem',
                //     'user_employees.employee_name',
                //     'user_employees.empl_id',
                //     'i_p_c_r_targets.is_additional_target',
                //     'i_p_c_r_targets.status AS target_status',
                //     'i_p_c_r_targets.ipcr_code',
                //     'individual_final_outputs.individual_output',
                //     'ipcr__semestrals.immediate_id',
                //     'ipcr__semestrals.next_higher'
                // )
                //     ->leftJoin('i_p_c_r_targets', 'ipcr__semestrals.id', '=', 'i_p_c_r_targets.ipcr_semester_id')
                //     ->leftJoin('individual_final_outputs', 'individual_final_outputs.ipcr_code', 'i_p_c_r_targets.ipcr_code')
                //     ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                //     ->when($request->search, function ($query, $searchItem) {
                //         $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                //     })
                //     ->where('i_p_c_r_targets.is_additional_target', 1)
                //     ->where(function ($query) {
                //         $query->where('ipcr__semestrals.status', 1);
                //         // ->orWhere('ipcr__semestrals.status', 2);
                //     })
                //     ->where('ipcr__semestrals.next_higher', $empl_code)
                //     ->where(function ($query) {
                //         $query->where('i_p_c_r_targets.status', 1)
                //             ->orWhere('i_p_c_r_targets.status', 2);
                //     })
            )
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'dpcr_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'dpcr_targets.is_additional_target',
                    'dpcr_targets.status AS target_status',
                    'dpcr_targets.idDPCR AS individual_final_output_id',
                    'division_outputs.output AS individual_output',
                    'division_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"dpcr" AS type')
                )
                    ->leftJoin('dpcr_targets', 'ipcr__semestrals.id', '=', 'dpcr_targets.ipcr_semestral_id')
                    ->leftJoin('division_outputs', 'division_outputs.id', 'dpcr_targets.idDPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('dpcr_targets.is_additional_target', 1)
                    ->where('dpcr_targets.status', '1')
                    ->where('ipcr__semestrals.next_higher', $empl_code)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })

            )
            // IPCR for Hospital Employees
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'individual_final_outputs.individual_output',
                    'individual_final_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('individual_final_outputs', 'individual_final_outputs.id', 'hospital_targets.idIPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '1')
                    ->where('ipcr__semestrals.next_higher', $empl_code)
                    ->where('idIPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })

            )
            // HOSPITAL HIPCR
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'hospital_individual_outputs.output AS individual_output',
                    'hospital_individual_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('hospital_individual_outputs', 'hospital_individual_outputs.id', 'hospital_targets.idHIPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '1')
                    ->where('ipcr__semestrals.next_higher', $empl_code)
                    ->where('idHIPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })

            )
            // HOSPITAL SPCR
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'hospital_section_outputs.output AS individual_output',
                    'hospital_section_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('hospital_section_outputs', 'hospital_section_outputs.id', 'hospital_targets.idHSPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '1')
                    ->where('ipcr__semestrals.next_higher', $empl_code)
                    ->where('idHSPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })

            )
            // DPCR for Hospital Employees
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'division_outputs.output AS individual_output',
                    'division_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('division_outputs', 'division_outputs.id', 'hospital_targets.idDPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '1')
                    ->where('ipcr__semestrals.next_higher', $empl_code)
                    ->where('idDPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })
            )
            // HOSPITAL HDPCR
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'hospital_division_outputs.output AS individual_output',
                    'hospital_division_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('hospital_division_outputs', 'hospital_division_outputs.id', 'hospital_targets.idHDPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '1')
                    ->where('ipcr__semestrals.next_higher', $empl_code)
                    ->where('idHDPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })
            )
            // HOSPITAL HPCR
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'hospital_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'user_employees.position_long_title',
                    'hospital_targets.is_additional_target',
                    'hospital_targets.status AS target_status',
                    'hospital_targets.idIPCR AS individual_final_output_id',
                    'hospital_outputs.output AS individual_output',
                    'hospital_outputs.performance_measure',
                    'ipcr__semestrals.prob_type',
                    'ipcr__semestrals.immediate_id',
                    'ipcr__semestrals.next_higher',
                    DB::raw('"hos" AS type')
                )
                    ->leftJoin('hospital_targets', 'ipcr__semestrals.id', '=', 'hospital_targets.ipcr_semestral_id')
                    ->leftJoin('hospital_outputs', 'hospital_outputs.id', 'hospital_targets.idHPCR')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('hospital_targets.is_additional_target', 1)
                    ->where('hospital_targets.status', '1')
                    ->where('ipcr__semestrals.next_higher', $empl_code)
                    ->where('idHPCR', '!=', null)
                    ->when($request->search, function ($query, $searchItem) {
                        $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
                    })
            )
            ->get()->map(function ($item) {
                // dd($item);
                return [
                    'is_div_head' => employee_division_head($item->empl_id),
                    'id' => $item->id,
                    'id_target' => $item->id_target,
                    'status' => $item->status,
                    'year' => $item->year,
                    'sem' => $item->sem,
                    'employee_name' => $item->employee_name,
                    'empl_id' => $item->empl_id,
                    'employee_position' => $item->position_long_title,
                    'is_additional_target' => $item->is_additional_target,
                    'target_status' => $item->target_status,
                    'ipcr_code' => $item->ipcr_code,
                    'individual_output' => $item->individual_output,
                    'performance_measure' => $item->performance_measure,
                    'immediate_id' => $item->immediate_id,
                    'next_higher' => $item->next_higher,
                    'type' => $item->type,
                    'probationaryTemporaryEmployee' => $item->probationaryTemporaryEmployee,
                    'prob_type' => $item->prob_type,
                ];
            });
        // dd($targets_approve);
        // $rr = $this->ipcr_sem->where('next_higher', $empl_code)->where('ipcr__semestrals.status', '1')->get();
        // dd($rr);
        // dd($targets_approve);
        // dd($targets_review);

        // $targets_prob = ProbationaryTemporaryEmployees::select(
        //     'probationary_temporary_employees.id',
        //     DB::raw('NULL as id_target'),
        //     'probationary_temporary_employees.status',
        //     'probationary_temporary_employees.date_from',
        //     'probationary_temporary_employees.prob_status',
        //     'user_employees.employee_name',
        //     'user_employees.empl_id',
        //     DB::raw('NULL as is_additional_target'),
        //     DB::raw('NULL as target_status'),
        //     DB::raw('NULL as ipcr_code'),
        //     DB::raw('NULL as individual_output'),
        //     'probationary_temporary_employees.immediate_cats AS immediate_id',
        //     'probationary_temporary_employees.next_higher_cats AS next_higher'
        // )
        //     ->where(function ($query) use ($empl_code) {
        //         $query->where(function ($query) use ($empl_code) {
        //             $query->where('probationary_temporary_employees.immediate_cats', '=', $empl_code)
        //                 ->where('probationary_temporary_employees.status', '=', '0');
        //         })->orWhere(function ($query) use ($empl_code) {
        //             $query->where('probationary_temporary_employees.next_higher_cats', '=', $empl_code)
        //                 ->where('probationary_temporary_employees.status', '=', '1');
        //         });
        //     })
        //     ->when($request->search, function ($query, $searchItem) {
        //         $query->where('user_employees.employee_name', 'like', '%' . $searchItem . '%');
        //     })
        //     ->join('user_employees', 'user_employees.empl_id', 'probationary_temporary_employees.employee_code')
        //     ->get()
        //     ->map(function ($item) {
        //         $years = json_decode($item->date_from);
        //         $date = \Carbon\Carbon::parse($years[0]);
        //         $year = strval($date->year);
        //         return [
        //             'id' => $item->id,
        //             'id_target' => $item->id_target,
        //             'status' => $item->status,
        //             'year' => $item->year,
        //             'sem' => $item->sem,
        //             'employee_name' => $item->employee_name,
        //             'empl_id' => $item->empl_id,
        //             'is_additional_target' => $item->is_additional_target,
        //             'target_status' => $item->target_status,
        //             'immediate_id' => $item->immediate_id,
        //             'next_higher' => $item->next_higher
        //         ];
        //     });
        // dd($targets_review);->concat($targets_prob)
        // dd($targets_approve, $targets_review);
        $targeted = $targets_review->concat($targets_approve);
        // dd($targeted->pluck('type'));
        $targeted = $targeted->sortBy(function ($item) {
            // dd($item['target_status']);
            // Sorting logic based on multiple conditions
            if ($item['status'] === '0') {
                // dd('s0: ' . $item['status']);

                return 1; // Rows with 0 in status and 0 in target_status come first
            } elseif ($item['target_status'] === '0') {
                // dd('ts0: ' . $item['target_status']);

                return 2; // Rows with 0 in status and 1 in target_status come next
            } elseif ($item['status'] === '1') {
                // dd('s1: ' . $item['status']);

                return 3; // Rows with 1 in status and 0 in target_status come third
            } elseif ($item['target_status'] === '1') {
                // dd('ts1: ' . $item['status']);

                return 4; // Rows with 1 in status and 1 in target_status come fourth
            } elseif ($item['status'] === '2') {

                // dd('s2: ' . $item['status']);
                return 5; // Rows with 2 in status and 0 in target_status come fifth
            } elseif ($item['target_status'] === '2') {
                // dd('ts2: ' . $item['status']);

                return 6; // Rows with 2 in status and 1 in target_status come sixth
            }

            // Any other cases
        });
        $targeted = $targeted->values();
        // dd($targets_approve);
        // dd($empl_code);
        // Paginate the merged collection
        $perPage = 10; // Set the number of items per page here
        $page = request()->get('page', 1); // Get the current page number from the request

        $targets = new LengthAwarePaginator(
            $targeted->forPage($page, $perPage),
            $targeted->count(),
            $perPage,
            $page,
            ['path' => request()->url()] // Use the current URL as the path
        );
        // dd($targets);

        return inertia(
            'IPCR/Review/Index',
            [
                'targets' => $targets,
                "filters" => $request->only(['search']),
            ]
        );
    }
    public function updateStatus(Request $request, $status, $sem_id)
    {
        $attributes = $request->validate([
            'type' => 'required',
            'ipcr_semestral_id' => 'required',
            'employee_code' => 'required',
        ]);

        $data = $this->ipcr_sem::findOrFail($sem_id);
        // dd($data);
        $data->update([
            'status' => $request->status,
        ]);

        $msg = "Reviewed IPCR Target!";
        $type = "info";

        // Assuming $status is defined somewhere in your code
        if ($status == "2") {
            $type = "message";
            $msg = "Approved IPCR Target!";
        }
        if ($status == "-2") {
            $type = "message";
            $msg = "Returned IPCR Target";
        }
        // if ($request->remarks) {
        $rem = new ReturnRemarks();
        $rem->type = $request->type;
        $rem->ipcr_semestral_id = $request->ipcr_semestral_id;
        $rem->remarks = $request->remarks;
        $rem->employee_code = $request->employee_code;
        $rem->acted_by = auth()->user()->username;
        $rem->save();
        // }

        // Check if 'remarks' exists in the request and is not null
        // if ($request->has('remarks') && $request->input('remarks') !== null) {
        //     $attributes['remarks'] = $request->input('remarks');
        // }

        // Check if 'remarks' attribute is present in the $attributes array
        // If it's present and not null, create return_remarks
        // if (array_key_exists('remarks', $attributes) && $attributes['remarks'] !== null) {
        //     $this->return_remarks->create($attributes);
        // }

        //dd('status: '.$status.' sem_id:'.$sem_id);
        // dd($request);
        // $attributes = $request->validate([
        //     'type' => 'required',
        //     'remarks' => 'nullable|required',
        //     'ipcr_semestral_id' => 'required',
        //     'employee_code' => 'required',
        // ]);
        // $data = $this->ipcr_sem::findOrFail($sem_id);
        // $data->update([
        //     'status' => $request->status,
        // ]);
        // $msg = "Reviewed IPCR Target!";
        // $type = "info";
        // if ($status == "2") {
        //     $type = "message";
        //     $msg = "Approved IPCR Target!";
        // }
        // if ($status == "-2") {
        //     $type = "error";
        //     $msg = "Returned IPCR Target";
        // }


        // $this->return_remarks->create($attributes);
        return redirect('/review/approve')
            ->with($type, $msg);
    }
    public function updateStatusSem(Request $request, $status, $sem_id)
    {
        // dd($sem_id);
        // dd(auth()->user()->username);
        // dd($status);
        // dd($request->status);
        $attributes = $request->validate([
            'type' => 'required',
            'ipcr_semestral_id' => 'required',
            'employee_code' => 'required',
        ]);

        $data = $this->ipcr_sem::findOrFail($sem_id);
        $msg = "Reviewed IPCR Target!";
        $type = "info";
        $stt = $request->status;
        // Assuming $status is defined somewhere in your code
        if ($status == "2") {
            $type = "message";
            $msg = "Approved IPCR Target!";
        }
        if ($status == "-2") {
            $type = "message";
            $msg = "Returned IPCR Semestral Accomplishment";
        }

        if ($status == "-3") {

            if (auth()->user()->username == $data->immediate_id) {
                // dd("immediate");
                $stt = "0";
                $type = "message";
                $msg = "Recalled IPCR Target (for immediate)! ";
            } else {
                // dd("next higher");
                $type = "message";
                $stt = "1";
                $msg = "Recalled IPCR Target (for approver)!";
            }
        }
        $data->update([
            'status_accomplishment' => $stt,
        ]);


        // if ($request->remarks) {
        $rem = new ReturnRemarks();
        $rem->type = 'return semestral accomplishment';
        $rem->ipcr_semestral_id = $request->ipcr_semestral_id;
        $rem->remarks = $request->remarks;
        $rem->employee_code = $request->employee_code;
        $rem->acted_by = auth()->user()->username;
        $rem->save();
        // dd($rem);


        // $this->return_remarks->create($attributes);
        return redirect('/acted/particulars/accomp/lishments')
            ->with($type, $msg);
    }
    public function updateStatusProb(Request $request, $status, $sem_id)
    {
        // dd('PROB status: '.$status.' sem_id:'.$sem_id);
        $data = ProbationaryTemporaryEmployees::findOrFail($sem_id);
        $data->update([
            'status' => $request->status,
        ]);
        $msg = "Reviewed IPCR Target!";
        if ($status == "2") {
            $msg = "Approved ipcr Target!";
        }
        return redirect('/review/approve')
            ->with('message', $msg);
    }

    // /BACKUP
    public function index3(Request $request)
    {
        // dd(auth()->user());
        $empl_code = auth()->user()->username;
        // dd($empl_code);
        $targets_review = $this->ipcr_sem
            ->select(
                'ipcr__semestrals.id AS id',
                DB::raw('NULL as id_target'),
                'ipcr__semestrals.status AS status',
                'ipcr__semestrals.year AS year',
                'ipcr__semestrals.sem AS sem',
                'user_employees.employee_name',
                'user_employees.empl_id',
                DB::raw('NULL as is_additional_target'),
                DB::raw('NULL as target_status'),
                DB::raw('NULL as ipcr_code'),
                DB::raw('NULL as individual_output'),
            )
            ->where('status', '0')
            ->where('ipcr__semestrals.immediate_id', $empl_code)
            ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'i_p_c_r_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'i_p_c_r_targets.is_additional_target',
                    'i_p_c_r_targets.status AS target_status',
                    'i_p_c_r_targets.ipcr_code',
                    'individual_final_outputs.individual_output'
                )
                    ->leftJoin('i_p_c_r_targets', 'ipcr__semestrals.id', '=', 'i_p_c_r_targets.ipcr_semestral_id')
                    ->leftJoin('individual_final_outputs', 'individual_final_outputs.ipcr_code', 'i_p_c_r_targets.ipcr_code')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('i_p_c_r_targets.is_additional_target', 1)
                    ->where('i_p_c_r_targets.status', '0')
                    ->where('ipcr__semestrals.immediate_id', $empl_code)

            )
            ->distinct('ipcr_semestrals.id')
            ->get()->map(function ($item) {

                return [
                    'id' => $item->id,
                    'id_target' => $item->id_target,
                    'status' => $item->status,
                    'year' => $item->year,
                    'sem' => $item->sem,
                    'employee_name' => $item->employee_name,
                    'empl_id' => $item->empl_id,
                    'is_additional_target' => $item->is_additional_target,
                    'target_status' => $item->target_status,
                    'ipcr_code' => $item->ipcr_code,
                    'individual_output' => $item->individual_output
                ];
            });

        $targets_approve = $this->ipcr_sem
            ->select(
                'ipcr__semestrals.id AS id',
                DB::raw('NULL as id_target'),
                'ipcr__semestrals.status AS status',
                'ipcr__semestrals.year AS year',
                'ipcr__semestrals.sem AS sem',
                'user_employees.employee_name',
                'user_employees.empl_id',
                DB::raw('NULL as is_additional_target'),
                DB::raw('NULL as target_status'),
                DB::raw('NULL as ipcr_code'),
                DB::raw('NULL as individual_output'),
            )
            ->where(function ($query) {
                $query->where('status', 1)
                    ->orWhere('status', 2);
            })
            ->where('ipcr__semestrals.next_higher', $empl_code)
            ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
            ->distinct('ipcr_semestrals.id')
            ->union(
                Ipcr_Semestral::select(
                    'ipcr__semestrals.id AS id',
                    'i_p_c_r_targets.id as id_target',
                    'ipcr__semestrals.status AS status',
                    'ipcr__semestrals.year AS year',
                    'ipcr__semestrals.sem AS sem',
                    'user_employees.employee_name',
                    'user_employees.empl_id',
                    'i_p_c_r_targets.is_additional_target',
                    'i_p_c_r_targets.status AS target_status',
                    'i_p_c_r_targets.ipcr_code',
                    'individual_final_outputs.individual_output'
                )
                    ->leftJoin('i_p_c_r_targets', 'ipcr__semestrals.id', '=', 'i_p_c_r_targets.ipcr_semestral_id')
                    ->leftJoin('individual_final_outputs', 'individual_final_outputs.ipcr_code', 'i_p_c_r_targets.ipcr_code')
                    ->join('user_employees', 'user_employees.empl_id', 'ipcr__semestrals.employee_code')
                    ->where('i_p_c_r_targets.is_additional_target', 1)
                    ->where(function ($query) {
                        $query->where('ipcr__semestrals.status', 1)
                            ->orWhere('ipcr__semestrals.status', 2);
                    })
                    ->where('ipcr__semestrals.next_higher', $empl_code)
                    ->where(function ($query) {
                        $query->where('i_p_c_r_targets.status', 1)
                            ->orWhere('i_p_c_r_targets.status', 2);
                    })
            )
            ->get()->map(function ($item) {

                return [
                    'id' => $item->id,
                    'id_target' => $item->id_target,
                    'status' => $item->status,
                    'year' => $item->year,
                    'sem' => $item->sem,
                    'employee_name' => $item->employee_name,
                    'empl_id' => $item->empl_id,
                    'is_additional_target' => $item->is_additional_target,
                    'target_status' => $item->target_status,
                    'ipcr_code' => $item->ipcr_code,
                    'individual_output' => $item->individual_output
                ];
            });
        // dd($targets_approve);
        // $rr = $this->ipcr_sem->where('next_higher', $empl_code)->where('ipcr__semestrals.status', '1')->get();
        // dd($rr);
        // dd($targets_approve);
        // dd($targets_review);

        $targets_prob = ProbationaryTemporaryEmployees::select(
            'probationary_temporary_employees.id',
            DB::raw('NULL as id_target'),
            'probationary_temporary_employees.status',
            'probationary_temporary_employees.date_from',
            'probationary_temporary_employees.prob_status',
            'user_employees.employee_name',
            'user_employees.empl_id',
            DB::raw('NULL as is_additional_target'),
            DB::raw('NULL as target_status'),
            DB::raw('NULL as ipcr_code'),
            DB::raw('NULL as individual_output'),
        )
            ->where(function ($query) use ($empl_code) {
                $query->where(function ($query) use ($empl_code) {
                    $query->where('probationary_temporary_employees.immediate_cats', '=', $empl_code)
                        ->where('probationary_temporary_employees.status', '=', '0');
                })->orWhere(function ($query) use ($empl_code) {
                    $query->where('probationary_temporary_employees.next_higher_cats', '=', $empl_code)
                        ->where('probationary_temporary_employees.status', '=', '1');
                });
            })
            ->join('user_employees', 'user_employees.empl_id', 'probationary_temporary_employees.employee_code')
            ->get()
            ->map(function ($item) {
                $years = json_decode($item->date_from);
                $date = \Carbon\Carbon::parse($years[0]);
                $year = strval($date->year);
                return [
                    'id' => $item->id,
                    'id_target' => $item->id_target,
                    'status' => $item->status,
                    'year' => $item->year,
                    'sem' => $item->sem,
                    'employee_name' => $item->employee_name,
                    'empl_id' => $item->empl_id,
                    'is_additional_target' => $item->is_additional_target,
                    'target_status' => $item->target_status
                ];
            });
        // dd($targets_review);
        $targeted = $targets_review->concat($targets_approve)->concat($targets_prob);
        dd($targeted);
        $targeted = $targeted->sortBy(function ($item) {
            // dd($item['target_status']);
            // Sorting logic based on multiple conditions
            if ($item['status'] === '0') {
                // dd('s0: ' . $item['status']);

                return 1; // Rows with 0 in status and 0 in target_status come first
            } elseif ($item['target_status'] === '0') {
                // dd('ts0: ' . $item['target_status']);

                return 2; // Rows with 0 in status and 1 in target_status come next
            } elseif ($item['status'] === '1') {
                // dd('s1: ' . $item['status']);

                return 3; // Rows with 1 in status and 0 in target_status come third
            } elseif ($item['target_status'] === '1') {
                // dd('ts1: ' . $item['status']);

                return 4; // Rows with 1 in status and 1 in target_status come fourth
            } elseif ($item['status'] === '2') {

                // dd('s2: ' . $item['status']);
                return 5; // Rows with 2 in status and 0 in target_status come fifth
            } elseif ($item['target_status'] === '2') {
                // dd('ts2: ' . $item['status']);

                return 6; // Rows with 2 in status and 1 in target_status come sixth
            }

            // Any other cases
        });
        $targeted = $targeted->values();
        // dd($targets_approve);
        // dd($empl_code);
        // Paginate the merged collection
        $perPage = 10; // Set the number of items per page here
        $page = request()->get('page', 1); // Get the current page number from the request

        $targets = new LengthAwarePaginator(
            $targeted->forPage($page, $perPage),
            $targeted->count(),
            $perPage,
            $page,
            ['path' => request()->url()] // Use the current URL as the path
        );
        // dd($targets);

        return inertia(
            'IPCR/Review/Index',
            ['targets' => $targets]
        );
    }
}
