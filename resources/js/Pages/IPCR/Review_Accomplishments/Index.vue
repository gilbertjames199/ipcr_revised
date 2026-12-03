<template>
    <Head>
        <title>Home</title>
    </Head>

    <!--<p style="text-align: justify;">Sed ut perspiciatis, unde omnis iste natus error sit voluptatem accusantium doloremque laudantium, totam rem aperiam eaque ipsa, quae ab illo inventore veritatis et quasi architecto beatae vitae dicta sunt, explicabo. Nemo enim ipsam voluptatem, quia voluptas sit, aspernatur aut odit aut fugit, sed quia consequuntur magni dolores eos, qui ratione voluptatem sequi nesciunt, neque porro quisquam est, qui dolorem ipsum, quia dolor sit amet consectetur.
    </p>-->
    <div class="row gap-20 masonry pos-r">
        <div class="peers fxw-nw jc-sb ai-c">
            <!--SEMESTRAL***************************************************************************************-->
            <h3>Review/Approve Monthly Accomplishment</h3>
            <div class="peers">
                <div class="peer mR-10">
                    <input v-model="search" type="text" class="form-control form-control-sm" placeholder="Search...">
                </div>
            </div>
        </div>


        <div class="masonry-sizer col-md-6"></div>
        <div class="masonry-item w-100">
            <div class="row gap-20"></div>
            <div class="bgc-white p-20 bd">
                <div class="table-responsive">
                    <table class="table table-sm table-borderless table-striped table-hover">
                        <thead>
                            <tr class="bg-secondary text-white">
                                <th></th>
                                <th>Name</th>
                                <th>Period</th>
                                <th>Month</th>
                                <th>Status</th>
                                <th>Submitted at</th>
                                <!-- <th>Sem ID</th> -->
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="accomp in accomplishments.data">
                                <td>
                                    <!-- {{accomp }} -->

                                </td>
                                <td>{{ accomp.employee_name }}
                                    <span
                                        v-if="accomp.pending_count == 0 && accomp.coaching_reports == 0 &&
                                        (
                                            (accomp.year == 2026 && accomp.sem == 2) ||
                                            accomp.year > 2026
                                        )"
                                        class="text-danger font-weight-bold mt-2"
                                    >
                                        <i>(<strong>Coaching Report required before review</strong>)</i>
                                    </span>
                                </td>
                                <td>
                                    <span v-if="accomp.prob_type=='s'">{{ getPeriod(accomp.sem, accomp.year) }}</span>
                                    <span v-else>{{ accomp.date_from }} <b>to</b> {{ accomp.date_to }}</span>
                                </td>
                                <td>
                                    <!-- {{ getMonthName(accomp.month) }} -->
                                    <span v-if="accomp.prob_type=='s'"><u>{{ getMonthName(accomp.month) }}</u></span>
                                    <span v-else><u>Not Applicable</u></span>
                                </td>
                                <!-- <td>{{ accomp.id }} - {{ accomp.accomp_id }}</td> - {{ accomp.month }}-->
                                <td>
                                    {{ getStatus(accomp.a_status) }}
                                    <!-- --- {{ accomp }} -->
                                </td>
                                <td>{{ accomp.submitted_at }}</td>
                                <td>
                                    <div class="dropdown dropstart">
                                        <button class="btn btn-secondary btn-sm action-btn" type="button"
                                            id="dropdownMenuButton1" data-bs-toggle="dropdown" aria-expanded="false">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                                fill="currentColor" class="bi bi-three-dots" viewBox="0 0 16 16">
                                                <path
                                                    d="M3 9.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm5 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm5 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z" />
                                            </svg>
                                        </button>
                                        <ul class="dropdown-menu action-dropdown" aria-labelledby="dropdownMenuButton1">
                                            <li v-if="accomp.sem === '1' || accomp.sem === '2'">
                                                <button class="dropdown-item" @click="showModalMonthly(
                                                    accomp.empl_id,
                                                    accomp.year,
                                                    accomp.id,
                                                    accomp.month,
                                                    accomp.sem,
                                                    accomp.employee_name,
                                                    accomp.office,
                                                    accomp.division,
                                                    accomp.immediate,
                                                    accomp.next_higher,
                                                    accomp.a_status,
                                                    accomp.position,
                                                    accomp.accomp_id,
                                                    accomp.emp_type,
                                                    accomp
                                                )">
                                                    <!-- empl_id, e_year, idsemestral, my_month, sem -->
                                                    View Monthly Accomplishments
                                                </button>
                                            </li>
                                            <li v-else>
                                                <button class="dropdown-item"
                                                    @click="showModal2(accomp.id, accomp.empl_id, accomp.employee_name, accomp.year, accomp.sem, accomp.status)">
                                                    View Submission
                                                </button>
                                            </li>
                                            <!-- <li>
                                                <button class="dropdown-item"
                                                    @click="viewDailyAccomplishments(accomp.empl_id, accomp.month, accomp.year)">
                                                    View Daily Accomplishments
                                                </button>
                                            </li> -->
                                            <li v-if="accomp.status === '1'">
                                                <Link class="dropdown-item" :href="`/ipcrtargets/${accomp.id}`">Approve
                                                </Link>
                                            </li>
                                            <li v-if="accomp.status === '0'">
                                                <Link class="dropdown-item" :href="`/ipcrtargets/${accomp.id}`">Review
                                                </Link>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <pagination :next="accomplishments.next_page_url" :prev="accomplishments.prev_page_url" />
                    Page {{ accomplishments.current_page }}
                </div>
            </div>
        </div>
        <LoadingOverlay
            :active="isLoading"
            :is-full-page="true"
            :can-cancel="false"
            loader="bars"
            />
        <!-- {{ report_link }} -->
        <Modal v-if="displayModal" @close-modal-event="hideModal">
            <div class="justify-content-center">
                <!-- {{ report_link }} -->

                <div style="text-align: center">
                    <h4>IPCR Accomplishment</h4>
                </div>
                <br>
                <div><b>Employee Name: </b><u>{{ emp_name }}</u></div>
                <div>
                    <b>Semester/Period: </b>
                    <u>
                        <span v-if="emp_sem === '1'">First Semester -January to June, </span>
                        <span v-if="emp_sem === '2'">Second Semester -July to December, </span>
                        {{ emp_year }}
                    </u>
                </div>
                <div>
                    <b>Status: </b>
                    <u>
                        <span v-if="emp_status === '0'">Submitted</span>
                        <span v-if="emp_status === '1'">Reviewed</span>
                    </u>
                </div>
                <div class="masonry-item w-100">
                    <div class="bgc-white p-20 bd">
                        <!-- {{ report_link }} -->
                        <div class="table-responsive">
                            <iframe :src="report_link" style="width:100%; height:450px" />
                        </div>
                    </div>
                </div>
                <div>
                    <b>Remarks:</b>
                    <input type="text" v-model="form.remarks" class="form-control" autocomplete="chrome-off"><br>
                </div>
                <div style="align: center">
                    <span v-if="imm_id === next_id">
                        <!-- {{ imm_id }}

                        {{ next_id }} -->
                        <button class="btn btn-primary text-white" @click="submitAction('2')">
                            Approve
                        </button>&nbsp;
                        <button class="btn btn-danger text-white" @click="submitAction('-2')">
                            Return
                        </button>
                    </span>
                    <span v-else>
                        <button class="btn btn-primary text-white" @click="submitAction('1')" v-if="emp_status === '0'">
                            Review
                        </button>
                        <button class="btn btn-primary text-white" @click="submitAction('2')" v-if="emp_status === '1'">
                            Approve
                        </button>&nbsp;
                        <button class="btn btn-primary text-white" @click="submitAction('3')" v-if="emp_status === '2'">
                            Final Approve
                        </button>&nbsp;

                        <button class="btn btn-danger text-white" @click="submitAction('-2')">
                            Return
                        </button>
                    </span>

                </div>
            </div>
        </Modal>
        <Modal2 v-if="displayModal2" @close-modal-event="hideModal2">
            <div class="justify-content-center">
                <div style="text-align: center">
                    <h4>IPCR Targets</h4>
                </div>
                <br>
                <div><b>Employee Name: </b><u>{{ emp_name }}</u></div>
                <!-- lendsgth: {{ length }}
                ipcr_targets: {{ ipcr_targets[0].quantity }} -->
                <!-- quantityArray : {{ quantityArray() }} -->
                <div class="masonry-item w-100">
                    <div class="bgc-white p-20 bd">
                        <div class="table-responsive">
                            <div v-if="ipcr_targets && ipcr_targets.length > 0">
                                <table class="table table-hover table-bordered border-dark">
                                    <!-- v-if="ipcr_targets[0].quantity" -->
                                    <tbody>
                                        <tr class="text-dark" style="background-color: #B7DEE8;">
                                            <th>IPCR Code</th>
                                            <th>Individual Final Output
                                                {{ ipcr_targets[0].quantity }}
                                            </th>

                                            <th v-for="(item, index) in parseQuantity(ipcr_targets[0].quantity)"
                                                :key="index">
                                                Month {{ index + 1 }}
                                            </th>
                                        </tr>
                                        <tr class="bg-secondary text-white">
                                            <td>{{ }}</td>
                                            <td :colspan="9 + parseFloat(parseQuantity(ipcr_targets[0].quantity).length)">
                                                <b>Core Function</b>
                                            </td>
                                        </tr>
                                        <tr v-for="target in ipcr_targets">
                                            <td v-if="target.ipcr_type == 'Core Function'"
                                                style="text-align: center; background-color: #edd29d">{{ target.ipcr_code }}
                                            </td>
                                            <td v-if="target.ipcr_type == 'Core Function'">{{ target.individual_output }}
                                            </td>
                                            <td v-if="target.ipcr_type == 'Core Function'"
                                                v-for="(quant, index) in parseQuantity(target.quantity)" :key="index">{{
                            quant
                        }}</td>
                                        </tr>
                                        <tr class="bg-secondary text-white">
                                            <td>{{ }}</td>
                                            <td :colspan="9 + parseFloat(parseQuantity(ipcr_targets[0].quantity).length)">
                                                <b>Support Function</b>
                                            </td>
                                        </tr>
                                        <tr v-for="target in ipcr_targets">
                                            <td v-if="target.ipcr_type == 'Support Function'"
                                                style="text-align: center; background-color: #edd29d">{{ target.ipcr_code }}
                                            </td>
                                            <td v-if="target.ipcr_type == 'Support Function'">{{ target.individual_output }}
                                            </td>
                                            <td v-if="target.ipcr_type == 'Support Function'"
                                                v-for="(quant, index) in parseQuantity(target.quantity)" :key="index">{{
                            quant
                        }}</td>
                                        </tr>
                                    </tbody>

                                </table>
                            </div>
                        </div>
                        <div style="align: center">
                            <button class="btn btn-primary text-white" @click="submitActionProb('1')"
                                v-if="emp_status === '0'">
                                Review
                            </button>
                            <button class="btn btn-primary text-white" @click="submitActionProb('2')"
                                v-if="emp_status === '1'">
                                Approve
                            </button>&nbsp;
                            <button class="btn btn-danger text-white" @click="showModal3()">
                                Return
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Modal2>
        <Modal3 v-if="displayModal3" @close-modal-event="hideModal3">
            <h3>Remarks</h3>
            <h5>State the reason for not reviewing/approving IPCR</h5>
            <input type="text" v-model="form.remarks" class="form-control" autocomplete="chrome-off"><br>
            <button class="btn btn-primary text-white" @click="submitReturnReason()">
                Done
            </button>&nbsp;
            <button class="btn btn-danger text-white" @click="cancelReason()">
                Cancel
            </button>
        </Modal3>
        <ModalDaily v-if="displayModalDaily" @close-modal-event="hideModalDaily">
            <div class="d-flex justify-content-center">
                <iframe :src="my_link" style="width:100%; height:450px" />
            </div>
        </ModalDaily>
        <ModalMonthly v-if="displayModalMonthly" @close-modal-event="hideModalMonthly" title="REVIEW/APPROVE EMPLOYEE ACCOMPLISHMENT">
            <!-- {{ form }} -->
            <!-- {{ id_accomp_selected }}
            core_support: {{ core_support }}
            Average_Point_Core: {{ Average_Point_Core }}
            Average_Point_Support: {{ Average_Point_Support }} -->
            <!-- {{ form.monthly_ratings }} -->
              <!-- {{accomp_active_object}} -->

            <div class="masonry-item w-100">

                <form @submit="handleSubmit">
                    <div class="bg-light p-20 bd">

                        <div class="table-responsive">
                            <table class="table table-sm table-borderless">
                                <tbody>
                                    <tr>
                                        <td>
                                            <div><b>Employee name: </b><u>{{ emp_name }}</u></div>
                                            <div>
                                                <b>Semester/Period: </b>
                                                <u>
                                                    <span v-if="accomp_active_object.prob_type=='s'">
                                                        <span v-if="emp_sem === '1'">First Semester -January to June, </span>
                                                        <span v-if="emp_sem === '2'">Second Semester -July to December, </span>
                                                        {{ emp_year }}
                                                    </span>
                                                    <span v-else>
                                                        {{ accomp_active_object.date_from }} <b>to</b> {{ accomp_active_object.date_to }}
                                                    </span>
                                                </u>
                                            </div>
                                            <div><b>Month: </b>
                                                <span v-if="accomp_active_object.prob_type=='s'"><u>{{ emp_month }}</u></span>
                                                <span v-else><u>Not Applicable</u></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div><b>Division: </b><u>{{ emp_division }}</u></div>
                                            <div><b>Position: </b>
                                                <u>{{ emp_position }}</u>
                                            </div>
                                            <div>
                                                <b>Status: </b>
                                                <u>
                                                    <span v-if="emp_status === '0'">Submitted</span>
                                                    <span v-if="emp_status === '1'">Reviewed</span>
                                                </u>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div v-if="needs_updating" class="alert alert-warning d-flex align-items-center gap-2" role="alert">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-exclamation-triangle-fill" viewBox="0 0 16 16">
                            <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>
                        </svg>
                        <span>
                        <strong>Warning:</strong> The selected monthly accomplishment is not updated.
                        Please review and save your ratings. Click here: <button
                                class="btn p-0 text-info"
                                style="background: transparent; border: none; cursor: pointer;"
                                title="Reload Scores"
                                @click="loadScores(
                                            form.employee_code,
                                            emp_sem_id,
                                            emp_month_num,
                                            emp_year)"
                                v-if="current_key">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 16 16">
                                    <path d="M8 3a5 5 0 1 0 4.546 2.914"/>
                                    <path d="M8 4.466V.534a.25.25 0 0 1 .41-.192l2.36 1.966a.25.25 0 0 1 0 .384L8.41 4.658A.25.25 0 0 1 8 4.466"/>
                                    </svg>
                            </button> to reload.
                        </span>
                    </div>

                    <div class="bgc-white p-20 bd">
                        <!-- {{ form.monthly_ratings }} -->
                        <!-- {{ form.monthly_ratings[0] }} -->
                        <div class="d-flex justify-content-end mb-2">
                            <button
                                class="btn p-0 text-info"
                                style="background: transparent; border: none; cursor: pointer;"
                                title="Reload Scores"
                                @click="loadScores(
                                            form.employee_code,
                                            emp_sem_id,
                                            emp_month_num,
                                            emp_year)"
                                v-if="current_key">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 16 16">
                                    <path d="M8 3a5 5 0 1 0 4.546 2.914"/>
                                    <path d="M8 4.466V.534a.25.25 0 0 1 .41-.192l2.36 1.966a.25.25 0 0 1 0 .384L8.41 4.658A.25.25 0 0 1 8 4.466"/>
                                    </svg>
                            </button>
                        </div>
                        <button class="link-button" @click="toggleVisibility(true)" v-if="!accomp_visible">Expand All</button>
                        <button class="link-button" @click="toggleVisibility(false)" v-if="accomp_visible">Collapse All</button>

                        <div class="table-responsive">

                        </div>
                        <!-- class="table-responsive" -->
                        <div class="fixed-table">
                            <table class="table table-sm table-bordered border-dark table-hover fixed-table">
                                <tbody>
                                    <tr>
                                        <td colspan="8" style="background-color: #0e8bab; color: white"><h5>CORE FUNCTION</h5></td>
                                    </tr>
                                    <template v-for="(dat,index) in form.monthly_ratings" :key="index">

                                        <tr  v-if="dat.type === 'Core Function'" :style="{ backgroundColor: dat.visible ? '#ccfffe' : '#fcf6e6' }">
                                            <td @click="setVisibility(dat.visible, index)" style="cursor: pointer; width: 37%; table-layout: fixed;" rowspan="2">
                                                <b>{{ dat.performance_measure + " " + dat.output }}</b>

                                                <!-- {{ dat.idifo }}
                                                {{ dat.daily }} -->
                                            </td>
                                            <td style="padding: 8px; word-wrap: break-word; overflow-wrap: break-word; white-space: normal;" rowspan="1">
                                                {{ form.monthly_ratings[index].quality1 }}
                                                <!-- prescribed_period: {{ dat['prescribed_period '] }} -->
                                                <!-- {{dat.prescribed_period}}
                                                {{ form.monthly_ratings[index] }} -->
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>{{ form.monthly_ratings[index].quality2 }}</div>
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>{{ form.monthly_ratings[index].quality3 }}</div>
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>Standard Response Time
                                                    {{ form.monthly_ratings[index].prescribed_period
                                                        ? "(" + form.monthly_ratings[index].prescribed_period + ")"
                                                        : (dat['prescribed_period '] ? "(" + dat['prescribed_period '] + ")" : "")
                                                    }}
                                                    <!-- --{{ form.monthly_ratings[index].prescribed_period }} -->
                                                    <!-- {{ form.monthly_ratings[index].prescribed_period ? "(" + form.monthly_ratings[index].prescribed_period + ")" : "" }} -->
                                                </div>
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>Quantity Based</div>
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>Optimum use of resources</div>
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>Timeliness (Deadline)</div>
                                            </td>
                                        </tr>
                                        <tr  v-if="dat.type === 'Core Function'" :style="{ backgroundColor: dat.visible ? '#ccfffe' : '#fcf6e6' }">
                                            <!-- Q1 -->
                                            <td rowspan="1" style="width: 9%;">
                                                <!-- updateScores -->
                                                <select v-model="form.monthly_ratings[index].q1" class="form-control"
                                                    @change="updateLocalMonthlyTarget('q1',form.monthly_ratings[index].q1,form.monthly_ratings[index].monthly_rating_id)">
                                                    <option v-for="option in getQualityOptions(dat.quality1)" :key="option.value" :value="option.value">
                                                        {{ option.label }}
                                                    </option>
                                                </select>

                                                <!-- MOTHLY RATINGS Q! ERROR CHECK -->
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].q1), 'Yes') && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].q1)) }}</b>
                                                </div>
                                            </td>
                                            <!-- Q2 -->
                                            <td rowspan="1" style="width: 9%;">
                                                <select v-model="form.monthly_ratings[index].q2" class="form-control"
                                                @change="updateLocalMonthlyTarget('q2',form.monthly_ratings[index].q2,form.monthly_ratings[index].monthly_rating_id)"
                                                >
                                                    <option v-for="option in getQualityOptions(dat.quality2)" :key="option.value" :value="option.value">
                                                        {{ option.label}}
                                                    </option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].q2), 'Yes') && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].q2)) }}</b>
                                                </div>
                                            </td>
                                            <!-- Q3 -->
                                            <td rowspan="1" style="width: 9%;">
                                                <select v-model="form.monthly_ratings[index].q3" class="form-control"
                                                @change="updateLocalMonthlyTarget('q3',form.monthly_ratings[index].q3,form.monthly_ratings[index].monthly_rating_id)"
                                                >
                                                    <option v-for="option in getQualityOptions(dat.quality3)" :key="option.value" :value="option.value">
                                                        {{ option.label }}
                                                    </option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].q3), 'Yes') && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].q3)) }}</b>
                                                </div>
                                            </td>
                                            <!-- E1 -->
                                            <td rowspan="1" style="width: 9%;">
                                                <select v-model="form.monthly_ratings[index].e1" :disabled="dat.efficiency1 === 'No'"
                                                    class="form-control"
                                                    @change="updateLocalMonthlyTarget('e1',form.monthly_ratings[index].e1,form.monthly_ratings[index].monthly_rating_id)"
                                                    :style="dat.efficiency1 === 'No' ? 'background-color: #ABB3BFFF; color: #212427FF; cursor: not-allowed;' : ''">
                                                    <option value="5">5 - Very Early</option>
                                                    <option value="4">4 - Early</option>
                                                    <option value="3">3 - On Time</option>
                                                    <option value="2">2 - Late</option>
                                                    <option value="1">1 - Very Late</option>
                                                    <option value="0">None</option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].e1),dat.efficiency1) && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].e1)) }}</b>
                                                </div>
                                            </td>
                                            <!-- E2 -->
                                            <td rowspan="1" style="width: 9%;">
                                                <select v-model="form.monthly_ratings[index].e2"
                                                    :disabled="dat.efficiency2 === 'No'" class="form-control"
                                                    @change="updateLocalMonthlyTarget('e2',form.monthly_ratings[index].e2,form.monthly_ratings[index].monthly_rating_id)"
                                                    :style="dat.efficiency2 === 'No' ? 'background-color: #ABB3BFFF; color: #212427FF; cursor: not-allowed;' : ''">
                                                    <option value="5">5 - 100%</option>
                                                    <option value="4">4 - 90% - 99%</option>
                                                    <option value="3">3 - 80% - 89%</option>
                                                    <option value="2">2 - 70% - 79%</option>
                                                    <option value="1">1 - 69% and below</option>
                                                    <option value="0">None</option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].e2),dat.efficiency2) && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].e2)) }}</b>
                                                </div>
                                            </td>
                                            <!-- E3 -->
                                            <td rowspan="1" style="width: 9%;">
                                                <select v-model="form.monthly_ratings[index].e3"
                                                    :disabled="dat.efficiency3 === 'No'" class="form-control"
                                                    @change="updateLocalMonthlyTarget('e3',form.monthly_ratings[index].e3,form.monthly_ratings[index].monthly_rating_id)"
                                                    :style="dat.efficiency3 === 'No' ? 'background-color: #ABB3BFFF; color: #212427FF; cursor: not-allowed;' : ''">
                                                    <option value="5">5 - Resources are used to their fullest potential, resulted in the highest possible output and value.</option>
                                                    <option value="4">4 - Resources are effectively utilized, maximized the output and minimized the waste. </option>
                                                    <option value="3">3 - Resources are reasonably utilized.</option>
                                                    <option value="2">2 - Resources are utilized but there is a room for improvement.</option>
                                                    <option value="1">1 - Resources are poorly utilized or wasted.</option>
                                                    <option value="0">None</option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].e3),dat.efficiency3) && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].e3)) }}</b>
                                                </div>
                                            </td>
                                            <!-- T1 -->
                                            <td rowspan="1" style="width: 9%;">
                                                <select v-model="form.monthly_ratings[index].t1"
                                                    :disabled="dat.timeliness === 'No'" class="form-control"
                                                    @change="updateLocalMonthlyTarget('t1',form.monthly_ratings[index].t1,form.monthly_ratings[index].monthly_rating_id)"
                                                    :style="dat.timeliness === 'No' ? 'background-color: #ABB3BFFF; color: #212427FF; cursor: not-allowed;' : ''">
                                                    <option value="5">5 - 6 - more days advance</option>
                                                    <option value="4">4 - 1-5 days advance</option>
                                                    <option value="3">3 - On time</option>
                                                    <option value="2">2 - 1-5 days delayed</option>
                                                    <option value="1">1 - 6 - more days delayed</option>
                                                    <option value="0">None</option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].t1),dat.timeliness) && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].t1)) }}</b>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr v-if="dat.type === 'Core Function' && dat.visible">
                                            <td colspan="8" >
                                                <p v-if="parseFloat(dat.count_daily)>0">
                                                    <b>DAILY ACCOMPLISHMENTS</b>
                                                    <table class="table table-sm table-bordered border-dark table-hover" >
                                                        <thead>
                                                            <tr style="background-color: #e3e3e3;">
                                                                <th style="width: 10%;">Date</th>
                                                                <th>Particular</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr v-for="daily_accomp in dat.daily" v-if="dat.type === 'Core Function'">
                                                                <td><b>{{ daily_accomp.date }}</b></td>
                                                                <td>{{ daily_accomp.description }}</td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </p>
                                                <p v-else>
                                                    <span class="fs-6 c-red-500">
                                                        <b>NO ACCOMPLISHMENTS FOUND!!!</b>
                                                    </span>
                                                </p>
                                            </td>

                                        </tr>

                                    </template>
                                    <tr>
                                        <td colspan="8" style="background-color: #0e8bab; color: white" ><h5>SUPPORT FUNCTION</h5></td>
                                    </tr>
                                    <template v-for="(dat,index) in form.monthly_ratings" :key="index" >
                                        <tr  v-if="dat.type === 'Support Function'" :style="{ backgroundColor: dat.visible ? '#ccfffe' : '#fcf6e6' }">
                                            <td @click="setVisibility(dat.visible, index)" style="cursor: pointer; width: 37%; table-layout: fixed;" rowspan="2">
                                                <b>{{ dat.performance_measure + " " + dat.output }}</b> </td>
                                            <td rowspan="1" style="padding: 8px; word-wrap: break-word; overflow-wrap: break-word; white-space: normal;" >
                                                {{ form.monthly_ratings[index].quality1 }}
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>{{ form.monthly_ratings[index].quality2 }}</div>
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>{{ form.monthly_ratings[index].quality3 }}</div>
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>
                                                    Standard Response Time {{ form.monthly_ratings[index].prescribed_period ?
                                                    "(" + form.monthly_ratings[index].prescribed_period + ")" : "" }}
                                                </div>
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>Quantity Based</div>
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>Optimum use of resources</div>
                                            </td>
                                            <td rowspan="1" style="width: 9% !important; white-space: normal; word-wrap: break-word;">
                                                <div>Timeliness (Deadline)</div>
                                            </td>
                                        </tr>
                                        <tr v-if="dat.type === 'Support Function'" :style="{ backgroundColor: dat.visible ? '#ccfffe' : '#fcf6e6' }" >
                                            <!-- Q1 -->
                                            <td>
                                                <select v-model="form.monthly_ratings[index].q1" class="form-control"
                                                @change="updateLocalMonthlyTarget('q1',form.monthly_ratings[index].q1,form.monthly_ratings[index].monthly_rating_id)"
                                                >
                                                    <option v-for="option in getQualityOptions(dat.quality1)" :key="option.value" :value="option.value">
                                                        {{ option.label }}
                                                    </option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].q1), 'Yes') && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].q1)) }}</b>
                                                </div>
                                            </td>
                                            <!-- Q2 -->
                                            <td>
                                                <select v-model="form.monthly_ratings[index].q2" class="form-control"
                                                @change="updateLocalMonthlyTarget('q2',form.monthly_ratings[index].q2,form.monthly_ratings[index].monthly_rating_id)">
                                                    <option v-for="option in getQualityOptions(dat.quality2)" :key="option.value" :value="option.value">
                                                        {{ option.label }}
                                                    </option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].q2), 'Yes') && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].q2)) }}</b>
                                                </div>
                                            </td>
                                            <!-- Q3 -->
                                            <td>
                                                <select v-model="form.monthly_ratings[index].q3" class="form-control"
                                                @change="updateLocalMonthlyTarget('q3',form.monthly_ratings[index].q3,form.monthly_ratings[index].monthly_rating_id)">
                                                    <option v-for="option in getQualityOptions(dat.quality3)" :key="option.value" :value="option.value">
                                                        {{ option.label }}
                                                    </option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].q3), 'Yes') && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].q3)) }}</b>
                                                </div>
                                            </td>
                                            <!-- E1 -->
                                            <td>
                                                <select v-model="form.monthly_ratings[index].e1"
                                                    :disabled="dat.efficiency1 === 'No'" class="form-control"
                                                    @change="updateLocalMonthlyTarget('e1',form.monthly_ratings[index].e1,form.monthly_ratings[index].monthly_rating_id)"
                                                    :style="dat.efficiency1 === 'No' ? 'background-color: #ABB3BFFF; color: #212427FF; cursor: not-allowed;' : ''">
                                                    <option value="5">5 - Very Early</option>
                                                    <option value="4">4 - Early</option>
                                                    <option value="3">3 - On Time</option>
                                                    <option value="2">2 - Late</option>
                                                    <option value="1">1 - Very Late</option>
                                                    <option value="0">None</option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].e1),dat.efficiency1) && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].e1)) }}</b>
                                                </div>
                                            </td>
                                            <!-- E2 -->
                                            <td>
                                                <select v-model="form.monthly_ratings[index].e2"
                                                    :disabled="dat.efficiency2 === 'No'" class="form-control"
                                                    @change="updateLocalMonthlyTarget('e2',form.monthly_ratings[index].e2,form.monthly_ratings[index].monthly_rating_id)"
                                                    :style="dat.efficiency2 === 'No' ? 'background-color: #ABB3BFFF; color: #212427FF; cursor: not-allowed;' : ''">
                                                    <option value="5">5 - 100%</option>
                                                    <option value="4">4 - 90% - 99%</option>
                                                    <option value="3">3 - 80% - 89%</option>
                                                    <option value="2">2 - 70% - 79%</option>
                                                    <option value="1">1 - 69% and below</option>
                                                    <option value="0">None</option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].e2),dat.efficiency2) && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].e2)) }}</b>
                                                </div>
                                            </td>
                                            <!-- E3 -->
                                            <td>
                                                <select v-model="form.monthly_ratings[index].e3"
                                                :disabled="dat.efficiency3 === 'No'" class="form-control"
                                                @change="updateLocalMonthlyTarget('e3',form.monthly_ratings[index].e3,form.monthly_ratings[index].monthly_rating_id)"
                                                :style="dat.efficiency3 === 'No' ? 'background-color: #ABB3BFFF; color: #212427FF; cursor: not-allowed;' : ''">
                                                    <option value="5">5 - Resources are used to their fullest potential, resulted in the highest possible output and value.</option>
                                                    <option value="4">4 - Resources are effectively utilized, maximized the output and minimized the waste. </option>
                                                    <option value="3">3 - Resources are reasonably utilized.</option>
                                                    <option value="2">2 - Resources are utilized but there is a room for improvement.</option>
                                                    <option value="1">1 - Resources are poorly utilized or wasted.</option>
                                                    <option value="0">None</option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].e3),dat.efficiency3) && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].e3)) }}</b>
                                                </div>
                                            </td>
                                            <!-- T1 -->
                                            <td>
                                                <select v-model="form.monthly_ratings[index].t1"
                                                    :disabled="dat.timeliness === 'No'" class="form-control"
                                                    @change="updateLocalMonthlyTarget('t1',form.monthly_ratings[index].t1,form.monthly_ratings[index].monthly_rating_id)"
                                                    :style="dat.timeliness === 'No' ? 'background-color: #ABB3BFFF; color: #212427FF; cursor: not-allowed;' : ''">
                                                    <option value="5">5 - 6 - more days advance</option>
                                                    <option value="4">4 - 1-5 days advance</option>
                                                    <option value="3">3 - On time</option>
                                                    <option value="2">2 - 1-5 days delayed</option>
                                                    <option value="1">1 - 6 - more days delayed</option>
                                                    <option value="0">None</option>
                                                </select>
                                                <div class="fs-6 c-red-500"
                                                    v-if="!checkValid(parseFloat(form.monthly_ratings[index].t1),dat.timeliness) && (parseFloat(dat.count_daily)>0)">
                                                    <b>{{ returnValidStatement(parseFloat(form.monthly_ratings[index].t1)) }}</b>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr v-if="dat.type === 'Support Function' && dat.visible">
                                            <td colspan="8" >
                                                <p v-if="parseFloat(dat.count_daily)>0">
                                                    <h6>DAILY ACCOMPLISHMENTS</h6>
                                                    <table class="table table-sm table-bordered border-dark table-hover" >
                                                        <thead>
                                                            <tr style="background-color: #e3e3e3;">
                                                                <th style="width: 10%;">Date</th>
                                                                <!-- <th style="width: 40%;">
                                                                    <span v-if="emp_type=='div'">Division Output</span>
                                                                    <span v-if="emp_type=='emp'">Individual Final Output</span>
                                                                    <span v-if="emp_type=='hosp'">Hospital Final Output</span>
                                                                    <span v-if="emp_type=='sec'">Section Output</span>
                                                                </th> -->
                                                                <th>Particular</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr v-for="daily_accomp in dat.daily" v-if="dat.type === 'Support Function'">
                                                                <td><b>{{ daily_accomp.date }}</b></td>
                                                                <!-- <td>{{ daily_accomp.individual_output }}</td> -->
                                                                <td>{{ daily_accomp.description }}</td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </p>
                                                <p v-else>
                                                    <div class="fs-6 c-red-500">
                                                        <b>NO ACCOMPLISHMENTS FOUND!!!</b>
                                                    </div>
                                                </p>
                                            </td>

                                        </tr>
                                        <!-- <tr v-for="daily_accomp in dat.daily" v-if="dat.type === 'Support Function'">
                                            <td>{{ daily_accomp.date }}</td>
                                            <td>{{ daily_accomp.individual_output }}</td>
                                            <td>{{ daily_accomp.description }}</td>
                                        </tr> -->
                                    </template>
                                    <!-- <tr>
                                        <td colspan="7"></td>
                                        <td>
                                            IBALIK NI HA!!!
                                            {{ AverageRate(QualityRate(dat.q1, dat.q2, dat.q3),
                                                EfficiencyRate(dat.efficiency1 == "No" ? 0: dat.e1, dat.efficiency2 == "No" ? 0: dat.e2, dat.efficiency3 == "No" ? 0: dat.e3),
                                                dat.timeliness == "No" ? 0: dat.time )}}
                                        </td>
                                    </tr> -->
                                </tbody>
                            </table>

                        </div>
                    </div>
                </form>
                <!-- {{ auth }} -->
                <!-- {{ this.form.monthly_ratings }} -->
            </div>
            <div>
                <!-- return_remarks: {{ remarks_api }} -->
                <b>Remarks:</b>
                <input type="text" v-model="form.remarks" class="form-control" autocomplete="chrome-off"><br>
            </div>
            <h5>
                <span class="text-danger" v-if="parseFloat(unrated_count)>1"> {{ unrated_count }} cells have invalid ratings</span>
                <span class="text-danger" v-else-if="parseFloat(unrated_count)>0">{{ unrated_count }} cell has an invalid rating</span>
            </h5>
            <div style="align: center">
                <!-- {{ imm_id }}

                {{ next_id }} -->
                <!-- <span v-if="imm_id === next_id">
                    <button class="btn btn-primary text-white" @click="submitAction('2')">
                        Approve
                    </button>&nbsp;
                    <button class="btn btn-danger text-white" @click="submitAction('-2')">
                        Return
                    </button>
                </span>
                v-else-->
                <!-- accomp_active_object: {{ accomp_active_object }} -
                employee_code: {{ form.employee_code }} -
                emp_sem_id: {{ emp_sem_id }} -
                emp_month: {{ emp_month }} -
                emp_month_num: {{ emp_month_num }} -
                emp_year: {{ emp_year }} -
                current_key: {{ current_key }} -
                emp_status: {{ emp_status }} - -->
                <span >

                    <!--
                    <button class="btn btn-info text-white" @click="saveScoresToDB()" v-if="current_key">
                        Save
                    </button>&nbsp; -->
                    <!-- /a/p/p/r/o/v/e/save/scores -->
                    <button class="btn btn-primary text-white" @click="submitActionNew('1')" v-if="emp_status === '0'">
                        Review
                    </button>
                    <button class="btn btn-primary text-white" @click="submitAction('2')" v-if="emp_status === '1'">
                        Approve
                    </button>&nbsp;
                    <button class="btn btn-primary text-white" @click="submitAction('3')" v-if="emp_status === '2'">
                        Final Approve
                    </button >&nbsp;
                    <button class="btn btn-danger text-white" @click="submitActionNew('-2')" v-if="emp_status==='0'">
                        Return
                    </button>
                    <button class="btn btn-danger text-white" @click="submitAction('0')" v-if="emp_status==='1'">
                        Return
                    </button>
                </span>

            </div>
        </ModalMonthly>
        <ModalApprove v-if="displayModalApprove" @close-modal-event="hideModalApprove" title="APPROVE EMPLOYEE ACCOMPLISHMENT">
            <div class="masonry-item w-100">
                <div class="row gap-20"></div>
                <div class="bgc-white p-20 bd">
                    <div class="d-flex justify-content-end mb-2">
                        <button
                            class="btn p-0 text-info"
                            style="background: transparent; border: none; cursor: pointer;"
                            title="Reload Scores"
                            @click="loadScores(
                                        form.employee_code,
                                        emp_sem_id,
                                        emp_month_num,
                                        emp_year)"
                            v-if="current_key">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 16 16">
                                <path d="M8 3a5 5 0 1 0 4.546 2.914"/>
                                <path d="M8 4.466V.534a.25.25 0 0 1 .41-.192l2.36 1.966a.25.25 0 0 1 0 .384L8.41 4.658A.25.25 0 0 1 8 4.466"/>
                                </svg>
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered border-dark table-hover">
                            <thead>
                                <tr style="background-color: #B7DEE8;" class="text-center table-bordered">
                                    <!-- <th style="width: 5%;" rowspan="2" colspan="1">IPCR Code</th> -->
                                    <th style="width: 15%;" rowspan="2" colspan="1">
                                        <!-- {{ data[0].Accomplishment_type == "ipcr"? "Individual Output": data[0].Accomplishment_type == "dpcr"? "Division Output" : "" }} -->
                                    </th>
                                    <th style="width: 30%;" rowspan="2" colspan="1">Success Indicator</th>
                                    <th style="width: 20%;" colspan="4">Rating</th>
                                    <th style="width: 20%;" rowspan="2" colspan="1">Remarks</th>
                                </tr>
                                <tr style="background-color: #B7DEE8;" class="text-center">
                                    <th style="width: 5%;">Quality Rating</th>
                                    <th style="width: 5%;">Efficiency Rating</th>
                                    <th style="width: 5%;">Timeliness Rating</th>
                                    <th style="width: 5%;">Average</th>
                                </tr>
                                <tr>

                                </tr>
                            </thead>
                            <tbody>
                                <!--CORE FUNCTION-->
                                <tr>
                                    <td colspan="7">
                                        <b>CORE FUNCTION</b>
                                    </td>
                                </tr>
                                <template v-for="(dat, index) in form.monthly_ratings" :key="index">
                                    <!-- {{ dat }} -->
                                    <tr v-if="dat.type === 'Core Function'"
                                        :class="{ opened: opened.includes(dat.individual_output) }" class="text-center">
                                        <td @click="toggle(dat.individual_output, index)"
                                            style="cursor: pointer; background-color: lightblue">{{ dat.individual_output }}
                                        </td>
                                        <td>{{ dat.efficiency1 == "Yes"? dat.performance_measure + " " + dat.individual_output + " with a satisfactory rating for quality/effectiveness and satisfactory in efficiency within " + dat.prescribed_period : dat.performance_measure + " " + dat.individual_output + " with a satisfactory rating for quality/effectiveness and satisfactory in efficiency on or before " + dat.timeliness }}</td>
                                        <td>{{ QualityRateApp(dat.q1, dat.q2, dat.q3)}}</td>
                                        <td>{{ EfficiencyRateApp(dat.efficiency1 == "No" ? 0: dat.e1, dat.efficiency2 == "No" ? 0: dat.e2, dat.efficiency3 == "No" ? 0: dat.e3)}}</td>
                                        <td>{{ dat.timeliness == "No" ? "Not to be Rated": dat.time == null? 0 : dat.time}}
                                            <!-- {{ dat.timeliness }} 9 -->
                                        </td>
                                        <td>{{ AverageRateApp(QualityRateApp(dat.q1, dat.q2, dat.q3), EfficiencyRateApp(dat.efficiency1 == "No" ? 0: dat.e1, dat.efficiency2 == "No" ? 0: dat.e2, dat.efficiency3 == "No" ? 0: dat.e3), dat.timeliness == "No" ? 0: dat.time )}}</td>
                                        <td v-html="dat.target_remarks ? dat.target_remarks + '<br>' + dat.remarks : dat.remarks"></td>
                                    </tr>
                                    <tr v-if="opened.includes(dat.individual_output) && dat.ipcr_type === 'Core Function'">
                                        <td colspan="7" class="background-white">
                                            <Transition name="bounce">
                                                <p v-if="show[index]">
                                                <table
                                                    class="table-responsive full-width table-bordered border-dark text-center">
                                                    <tbody>
                                                        <tr>
                                                            <th class="text-white text-center "
                                                                style="background-color: #727272;" colspan="14">
                                                                <h6>&nbsp;&nbsp;Accomplishment</h6>
                                                            </th>
                                                        </tr>
                                                    </tbody>
                                                    <tbody>
                                                        <tr>
                                                            <th colspan="3" style="text-align: center;">Quality/Effectiveness</th>
                                                            <th colspan="3" style="text-align: center;">Efficiency</th>
                                                            <th rowspan="2" style="text-align: center;">Timeliness</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="width: 15%;">{{ dat.quality1 }}</th>
                                                            <th style="width: 15%;">{{ dat.quality2 }}</th>
                                                            <th style="width: 15%;">{{ dat.quality3 }}</th>
                                                            <th style="width: 15%;">{{ "Standard Response Time"}}</th>
                                                            <th style="width: 15%;">{{ "Quantity Based"}}</th>
                                                            <th style="width: 15%;">{{ "Optimum use of resources" }}</th>

                                                        </tr>
                                                        <tr>
                                                            <td style="width: 15%;">{{ dat.q1 == null ? 0 : dat.q1 }}</td>
                                                            <td style="width: 15%;">{{ dat.q2 == null ? 0 : dat.q2 }}</td>
                                                            <td style="width: 15%;">{{ dat.q3 == null ? 0 : dat.q3 }}</td>
                                                            <td style="width: 15%;">{{ dat.efficiency1 == "No" ? "Not to be Rated": dat.e1 == null ? 0 : dat.e1  }}</td>
                                                            <td style="width: 15%;">{{ dat.efficiency2 == "No" ? "Not to be Rated": dat.e2 == null ? 0 : dat.e2  }}</td>
                                                            <td style="width: 15%;">{{ dat.efficiency3 == "No" ? "Not to be Rated": dat.e3 == null ? 0 : dat.e3  }}</td>
                                                            <td style="width: 15%;">{{ dat.timeliness == "No" ? "Not to be Rated": dat.time  == null ? 0 : dat.time }}</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                                </p>
                                            </Transition>
                                        </td>
                                    </tr>
                                </template>
                                <tr>
                                    <td colspan="6">
                                        <b style="float:right">Average Point Score - Core Function</b>
                                    </td>
                                    <td>
                                        {{ Average_Point_Core }}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6">
                                        <b style="float:right">Multiply by Weighted Allocation</b>
                                    </td>
                                    <td>
                                        70%
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6">
                                        <b style="float:right">Weighted Average Score - Core Function</b>
                                    </td>
                                    <td>
                                        {{ (Average_Point_Core * .70).toFixed(2) }}
                                    </td>
                                </tr>



                                <!-- //SUPPORT -->
                                <tr>
                                    <td colspan="7">
                                        <b>Support FUNCTION </b>
                                    </td>
                                </tr>
                                <template v-for="(dat, index) in form.monthly_ratings" :key="index">
                                    <tr v-if="dat.type === 'Support Function'"
                                        :class="{ opened: opened.includes(dat.individual_output) }" class="text-center">
                                        <td @click="toggle(dat.individual_output, index)"
                                            style="cursor: pointer; background-color: lightblue ">{{ dat.individual_output }}</td>
                                        <td>{{ dat.efficiency1 == "Yes"? dat.performance_measure + " " + dat.individual_output + " with a satisfactory rating for quality/effectiveness and satisfactory in efficiency within " + dat.prescribed_period : dat.performance_measure + " " + dat.individual_output + " with a satisfactory rating for quality/effectiveness and satisfactory in efficiency on or before " + dat.timeliness  }}</td>
                                        <td>{{ QualityRateApp (dat.q1, dat.q2, dat.q3)}}</td>
                                        <td>{{ EfficiencyRateApp(dat.efficiency1 == "No" ? 0: dat.e1, dat.efficiency2 == "No" ? 0: dat.e2, dat.efficiency3 == "No" ? 0: dat.e3)}}</td>
                                        <td>{{ dat.timeliness == "No" ? "Not to be Rated" : dat.time == null ? 0 : dat.time}}

                                        </td>
                                        <td>{{ AverageRateApp(QualityRateApp(dat.q1, dat.q2, dat.q3), EfficiencyRateApp(dat.efficiency1 == "No" ? 0: dat.e1, dat.efficiency2 == "No" ? 0: dat.e2, dat.efficiency3 == "No" ? 0: dat.e3), dat.timeliness == "No" ? 0: dat.time )}}</td>
                                        <td v-html="dat.target_remarks ? dat.target_remarks + '<br>' + dat.remarks : dat.remarks"></td>
                                    </tr>
                                    <tr v-if="opened.includes(dat.individual_output) && dat.ipcr_type === 'Support Function'">
                                        <td colspan="7" class="background-white">
                                            <Transition name="bounce">
                                                <p v-if="show[index]">
                                                <table
                                                    class="table-responsive full-width table-bordered border-dark text-center">
                                                    <tbody>
                                                        <tr>
                                                            <th class="text-white text-center "
                                                                style="background-color: #727272;" colspan="14">
                                                                <h6>&nbsp;&nbsp;Accomplishment</h6>
                                                            </th>
                                                        </tr>
                                                    </tbody>
                                                    <tbody>
                                                        <tr>
                                                            <th colspan="3" style="text-align: center;">Quality/Effectiveness</th>
                                                            <th colspan="3" style="text-align: center;">Efficiency</th>
                                                            <th rowspan="2" style="text-align: center;">Timeliness</th>
                                                        </tr>
                                                        <tr>
                                                            <th style="width: 15%;">{{ dat.quality1 }}</th>
                                                            <th style="width: 15%;">{{ dat.quality2 }}</th>
                                                            <th style="width: 15%;">{{ dat.quality3 }}</th>
                                                            <th style="width: 15%;">{{ "Standard Response Time"}}</th>
                                                            <th style="width: 15%;">{{ "Quantity Based"}}</th>
                                                            <th style="width: 15%;">{{ "Optimum use of resources" }}</th>
                                                        </tr>
                                                        <tr>
                                                            <td style="width: 15%;">{{ dat.q1 == null ? 0 : dat.q1 }}</td>
                                                            <td style="width: 15%;">{{ dat.q2 == null ? 0 : dat.q2 }}</td>
                                                            <td style="width: 15%;">{{ dat.q3 == null ? 0 : dat.q3 }}</td>
                                                            <td style="width: 15%;">{{ dat.efficiency1 == "No" ? "Not to be Rated": dat.e1 == null ? 0 : dat.e1  }}</td>
                                                            <td style="width: 15%;">{{ dat.efficiency2 == "No" ? "Not to be Rated": dat.e2 == null ? 0 : dat.e2  }}</td>
                                                            <td style="width: 15%;">{{ dat.efficiency3 == "No" ? "Not to be Rated": dat.e3 == null ? 0 : dat.e3  }}</td>
                                                            <td style="width: 15%;">{{ dat.timeliness == "No" ? "Not to be Rated": dat.time  == null ? 0 : dat.time }}</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                                </p>
                                            </Transition>
                                        </td>
                                    </tr>
                                </template>
                                <tr>
                                    <td colspan="6">
                                        <b style="float:right">Average Point Score - Support Function</b>
                                    </td>
                                    <td>
                                        {{ Average_Point_Support }}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6">
                                        <b style="float:right">Multiply by Weighted Allocation</b>
                                    </td>
                                    <td>
                                        30%
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6">
                                        <b style="float:right">Weighted Average Score - Support Function</b>
                                    </td>
                                    <td>
                                        {{ (Average_Point_Support * .30).toFixed(2) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6">
                                        <b style="float:right">Total Average Score</b>
                                    </td>
                                    <td>
                                        {{ getAdjectivalScore(Average_Point_Core * 0.70, Average_Point_Support * 0.30) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6">
                                        <b style="float:right">Additional Point Intervening Factor - if applicable -
                                            Maximum: 0.5 pts</b>
                                    </td>
                                    <td>

                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6">
                                        <b style="float:right">Total Final Average Rating</b>
                                    </td>
                                    <td style="background-color: yellow">
                                        <b>{{
                                            getAdjectivalScore(Average_Point_Core * 0.70, Average_Point_Support * 0.30)
                                            }}</b>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6">
                                        <b style="float:right">Final Adjectival Rating</b>
                                    </td>
                                    <td style="background-color: yellow">
                                        <b>{{ getAdjectivalRating(getAdjectivalScore(Average_Point_Core * 0.70,
                                            Average_Point_Support * 0.30)) }}</b>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="row justify-content-center">
                        <!-- <div class="col-md-12">
                            <pagination :next="data.next_page_url" :prev="data.prev_page_url" />
                        </div> -->
                    </div>
                    <div class="row justify-content-center">
                        <!-- <div class="col-md-12">
                            <p>
                                {{ data.from }} to {{ data.to }} of
                                {{ data.total }} entries
                            </p>
                        </div> -->
                    </div>
                </div>
            </div>
            <div>
                <!-- return_remarks: {{ remarks_api }} -->
                <b>Remarks:</b>
                <input type="text" v-model="form.remarks" class="form-control" autocomplete="chrome-off"><br>
            </div>
            <div>
                <span class="text-danger" v-if="parseFloat(unrated_count)>1"> {{ unrated_count }} cells have invalid ratings</span>
                <span class="text-danger" v-else-if="parseFloat(unrated_count)>0">{{ unrated_count }} cell has an invalid rating</span>
            </div>
            <div style="align: center">
                <!-- {{ imm_id }}

                {{ next_id }} -->
                    <button
                        class="btn btn-info text-white"
                        @click="loadScores(
                                    form.employee_code,
                                    emp_sem_id,
                                    emp_month_num,
                                    emp_year)"
                        v-if="current_key">
                            Reload Scores
                    </button>&nbsp;
                    <!-- <button class="btn btn-info text-white" @click="saveScoresToDB()" v-if="current_key">
                        Save
                    </button>&nbsp; -->
                <span v-if="imm_id === next_id">
                    <button class="btn btn-primary text-white" @click="submitAction('2')">
                        Approve
                    </button>&nbsp;
                    <button class="btn btn-danger text-white" @click="submitAction('-2')">
                        Return
                    </button>
                </span>
                <span v-else>
                    <button class="btn btn-primary text-white" @click="submitAction('1')" v-if="emp_status === '0'">
                        Review
                    </button>
                    <button class="btn btn-primary text-white" @click="submitAction('2')" v-if="emp_status === '1'">
                        Approve
                    </button>&nbsp;
                    <button class="btn btn-primary text-white" @click="submitAction('3')" v-if="emp_status === '2'">
                        Final Approve
                    </button >&nbsp;
                    <button class="btn btn-danger text-white" @click="submitAction('-2')" v-if="emp_status==='0'">
                        Return
                    </button>
                    <button class="btn btn-danger text-white" @click="submitAction('0')" v-if="emp_status==='1'">
                        Return
                    </button>
                </span>

            </div>
        </ModalApprove>

    </div>
</template>
<script>
import { useForm } from "@inertiajs/inertia-vue3";
import Filtering from "@/Shared/Filter";
import Pagination from "@/Shared/Pagination";
import Modal from "@/Shared/PrintModal";
import Modal2 from "@/Shared/PrintModal";
import Modal3 from "@/Shared/PrintModal";
import ModalDaily from "@/Shared/PrintModal";
import ModalMonthly from "@/Shared/ModalDynamicTitle";
import ModalApprove from "@/Shared/ModalDynamicTitle";
// import CoachingReport from '@/Pages/Coaching_Report/Create';
export default {
    props: {
        auth: Object,
        accomplishments: Object,
        filters: Object,
        pghead: String
    },
    computed: {
        quantityArray() {
            const allArrays = this.ipcr_targets.map(target => JSON.parse(target.quantity));
            const mergedArray = [].concat(...allArrays);
            var quant = JSON.parse(this.ipcr_targets[0].quantity)
            return mergedArray
        },
    },
    data() {
        return {
            unrated_count: 0,
            report_link: "",
            my_link: "",
            displayModal: false,
            modal_title: "Add",
            ipcr_targets: [],
            ipcr_accomplishments: [],
            core_support: [],
            emp_sem_id: "",
            emp_name: "",
            emp_year: "",
            emp_sem: "",
            emp_month: "",
            emp_month_num: "",
            emp_status: "",
            emp_position: "",
            empl_id: "",
            imm_id: "",
            next_id: "",
            emp_office: "",
            emp_division: "",
            employment_type_descr: "",
            displayModal2: false,
            displayModal3: false,
            displayModalDaily: false,
            displayModalMonthly: false,
            displayModalApprove: false,
            length: 0,
            id_accomp_selected: "",
            form_submitted: false,
            emp_type: "emp",
            form: useForm({
                type: "",
                remarks: "",
                ipcr_semestral_id: "",
                employee_code: "",
                ipcr_monthly_accomplishment_id: "",
                monthly_ratings: "",
            }),
            ratings_valid: true,
            accomp_visible: true,
            search: this.$props.filters.search,
            monthly_api: [],
            remarks_api: [],
            opened: [],
            tabulated_data: [],
            // show: false,
            show: [],
            Average_Point_Core: 0,
            Average_Point_Support: 0,
            Overall_score: 0,
            isLoading: false,
            accomp_active_object: [],
            local_monthly_targets: {},
            current_key: "",
            needs_updating: false,

        }
    },
    watch: {
    // "/approve/accomplishments",
        search: _.debounce(function (value) {
            this.$inertia.get(
                "/ipcr-app/accomplishments",
                { search: value },
                {
                    preserveScroll: true,
                    preserveState: true,
                    replace: true,
                }
            );
        }, 300),
    },
    components: {
        Pagination, Filtering, Modal, Modal2, Modal3, ModalDaily, ModalMonthly, ModalApprove
    },
    mounted(){
        // console.log(this.checkValid(NaN, 'Yes'));       // Should return false
        // console.log(this.checkValid('', 'Yes'));        // Should return false
        // console.log(this.checkValid(null, 'Yes'));      // Should return false
        // console.log(this.checkValid('NaN', 'Yes'));     // Should return false
        // console.log(this.checkValid(3, 'Yes'));         // Should return true
        // console.log(this.checkValid('3', 'Yes'));
        // console.log(this.checkValid(parseFloat(NaN), 'Yes'));
    },
    methods: {
        getQualityOptions(quality) {
            switch (quality) {
            case 'Acceptability':
                return [
                { value: 5, label: '5 - Exceeded the expectation, demonstrated high quality.' },
                { value: 4, label: '4 - Meet the criteria effectively.' },
                { value: 3, label: '3 - Meet the basic criteria but with room for improvement.' },
                { value: 2, label: '2 - Falling short of what is considered adequate.' },
                { value: 1, label: '1 - Doesn’t meet the criteria or requirements.' },
                { value: 0, label: 'None' }
                ];
            case 'Meeting Standard':
                return [
                { value: 5, label: '5 - Excelled in meeting the standards, demonstrated exceptional quality and performance.' },
                { value: 4, label: '4 - Meet the standard effectively and consistently.' },
                { value: 3, label: '3 - Meet the basic standard with some areas for enhancement.' },
                { value: 2, label: '2 - Barely meet the minimum standard.' },
                { value: 1, label: '1 - Failed to meet the standard.' },
                { value: 0, label: 'None' }
                ];
            case 'Client Satisfaction':
                return [
                { value: 5, label: '5 - Client is extremely satisfied, experienced exceptional value and quality.' },
                { value: 4, label: '4 - Exceeded the clients’ expectation. ' },
                { value: 3, label: '3 - Meet the clients’ expectation.' },
                { value: 2, label: '2 - The client is neither satisfied nor dissatisfied.' },
                { value: 1, label: '1 - The client is unhappy or unsatisfied with the service.' },
                { value: 0, label: 'None' }
                ];
            case 'Accuracy':
                return [
                { value: 5, label: '5 - Information or results are precise and exceeded the expected standards.' },
                { value: 4, label: '4 - Information or results are correct and reliable and meet the expected standards.' },
                { value: 3, label: '3 - Information or results are mostly correct but have minor errors or inaccuracy.' },
                { value: 2, label: '2 - Information or results have some errors or inconsistencies.' },
                { value: 1, label: '1 - Information or results are incorrect or unreliable.' },
                { value: 0, label: 'None' }
                ];
            case 'Completeness/Comprehensiveness':
                return [
                { value: 5, label: '5 - Extremely thorough and covering all relevant elements and surpassed the required standards.' },
                { value: 4, label: '4 - Have all the necessary elements and meet the required standards.' },
                { value: 3, label: '3 - Included most required elements but still have some minor gaps.' },
                { value: 2, label: '2 - Have some but not all required elements.' },
                { value: 1, label: '1 - Essential elements are lacking.' },
                { value: 0, label: 'None' }
                ];
            default:
                 return [
                { value: 5, label: '5 - Exceeded expectations by consistently taking proactive and innovative actions.' },
                { value: 4, label: '4 - Taken proactive steps and demonstrated self-motivation without constant supervision.' },
                { value: 3, label: '3 - Displayed reasonable amount of willingness to take action independently.' },
                { value: 2, label: '2 - Required prompting or encouragement to take action.' },
                { value: 1, label: '1 - Demonstrated little or no willingness to take action.' },
                { value: 0, label: 'None' }
                ];
            }
        },
        handleSubmit(event) {
            event.preventDefault();
            console.log("Form submission prevented.");
        },
        toggleVisibility(value) {
            // alert(value)
            this.accomp_visible=value
            this.form.monthly_ratings.forEach(row => {
                // alert(row.visible)
                row.visible = value;
            });
        },

        getToRep(ffunccod, ffunction, MOOE, PS) {
            // alert(data[0].FFUNCCOD);
            // var linkt="http://";
            // var jasper_ip = this.jasper_ip;
            // var jasper_link = 'jasperserver/flow.html?pp=u%3DJamshasadid%7Cr%3DManager%7Co%3DEMEA,Sales%7Cpa1%3DSweden&_flowId=viewReportFlow&_flowId=viewReportFlow&_flowId=viewReportFlow&ParentFolderUri=%2Freports%2Fplanning_system%2FOPCR_Standard&reportUnit=%2Freports%2Fplanning_system%2FOPCR_Standard%2FOPCR&standAlone=true&decorate=no&output=pdf';
            // var params = '&id=' + ffunccod + '&FUNCTION=' + ffunction + '&MOOE=' + MOOE + '&PS=' + PS;
            // var link1 = linkt + jasper_ip +jasper_link + params;
            // return link1;
        },

        async showModal(my_id, empl_id, e_name, e_year, e_sem, e_stat, accomp_id, month, position, office, division, immediate, next_higher, idsemestral, employment_type_descr) {
            this.emp_name = e_name;
            this.emp_year = e_year;
            this.emp_sem = e_sem;
            this.emp_status = e_stat;
            this.employment_type_descr = employment_type_descr;
            this.emp_sem_id = my_id;
            this.empl_id = empl_id;
            this.id_accomp_selected = accomp_id;
            this.form.ipcr_monthly_accomplishment_id = accomp_id;
            let my_month = this.getMonthName(month)
            this.form.employee_code = empl_id;
            this.imm_id = immediate;
            this.next_id = next_higher;
            let url = '/calculate-total/accomplishments/monthly/' + my_month + '/' + e_year + '/' + empl_id + '/' + idsemestral;
            // alert(empl_id);
            await axios.get(url).then((response) => {
                this.core_support = response.data;
                // console.log(this.core_support.ave_core);
            });

            var per = this.getMonthName(month)

            this.viewlink1(empl_id, e_name, e_stat, position, office, division, immediate, next_higher, e_sem, e_year, idsemestral, per, this.pghead, '33')
            this.displayModal = true;

        },
        viewlink1(emp_code, employee_name, emp_status, position, office, division, immediate, next_higher, sem, year, idsemestral, period, pghead, Average_Score) {

            var linkt = "http://";
            var jasper_ip = this.jasper_ip;
            var jasper_link = 'jasperserver/flow.html?pp=u%3DJamshasadid%7Cr%3DManager%7Co%3DEMEA%2CSales%7Cpa1%3DSweden&_flowId=viewReportFlow&_flowId=viewReportFlow&ParentFolderUri=%2Freports%2FIPCR%2FIPCR_Part1&reportUnit=%2Freports%2FIPCR%2FIPCR_Part1%2FAccomplishment_Part1&standAlone=true&decorate=no&output=pdf';
            var params = '&emp_code=' + emp_code + '&employee_name=' + employee_name + '&emp_status=' + this.employment_type_descr + '&position=' + position +
                '&office=' + office + '&division=' + division + '&immediate=' + immediate +
                '&next_higher=' + next_higher + '&sem=' + sem + '&year=' + year +
                '&idsemestral=' + idsemestral + '&period=' + period + '&pghead=' + pghead +
                '&Average_Point_Core=' + this.core_support.ave_core +
                '&Average_Point_Support=' + this.core_support.ave_support;
            var linkl = linkt + jasper_ip + jasper_link + params;
            this.report_link = linkl;
            return linkl;
        },
        viewlink(emp_code, employee_name, emp_status, position, office, division, immediate, next_higher, sem, year, idsemestral, period,) {
            //var linkt ="abcdefghijklo534gdmoivndfigudfhgdyfugdhfugidhfuigdhfiugmccxcxcxzczczxczxczxcxzc5fghjkliuhghghghaaa555l&&&&-";
            var linkt = "http://";
            var jasper_ip = this.jasper_ip;
            var jasper_link = 'jasperserver/flow.html?pp=u%3DJamshasadid%7Cr%3DManager%7Co%3DEMEA%2CSales%7Cpa1%3DSweden&_flowId=viewReportFlow&_flowId=viewReportFlow&ParentFolderUri=%2Freports%2FIPCR%2FIPCR_Monthly&reportUnit=%2Freports%2FIPCR%2FIPCR_Monthly%2FMonthly_IPCR&standAlone=true&decorate=no&output=pdf';
            var params = '&emp_code=' + emp_code + '&employee_name=' + employee_name + '&emp_status=' + emp_status + '&position=' + position + '&office=' + office + '&division=' + division + '&immediate=' + immediate + '&next_higher=' + next_higher + '&sem=' + sem + '&year=' + year + '&idsemestral=' + idsemestral + '&period=' + period + '&Score=' + this.score;
            this.form.employee_code = emp_code;
            var linkl = linkt + jasper_ip + jasper_link + params;
            this.report_link = linkl;
            return linkl;
        },
        setVisibility(is_visible, index) {
            // this.$set(this.form.monthly_ratings, index, { ...this.form.monthly_ratings[index], visible: !is_visible });
            this.form.monthly_ratings[index].visible = !is_visible;
        },
        hideModal() {
            this.displayModal = false;
        },
        hideModal2() {
            this.displayModal2 = false;
            this.displayModalDaily = false;
        },
        submitAction(stat) {
            // alert(stat);
            this.unrated_count=0;
            var acc = "";
            if (stat < 1) {
                acc = "return";
            } else if (stat < 2) {
                acc = "review";
            } else if (stat < 3) {
                acc = "approve";
            } else {
                acc = "final approve";
            }
            let text = "Are you sure you want to " + acc + " the IPCR Accomplishment for " + this.emp_month + ", " + this.emp_year +" ?";

            // alert(this.id_accomp_selected)
            // alert("/ipcrtargets/" + ipcr_id + "/"+ this.id+"/delete")/review/approve/
            var all_are_valid =this.checkIfScoresAreValid();
            this.form_submitted=true;
            this.Average_Point_Core = this.calculateAverageCore(this.form.monthly_ratings);
            console.log(this.form.monthly_ratings)
            console.log("this.Average_Point_Core:"+this.Average_Point_Core)
            this.Average_Point_Support = this.calculateAverageSupport(this.form.monthly_ratings);
            console.log(this.Average_Point_Core)
            console.log("this.Average_Point_Support:"+this.Average_Point_Support)
            // alert("stat: "+stat)
            if(stat!=2){
                if(all_are_valid || stat<0 || (stat==0 && this.emp_status==='1')){
                    if (confirm(text) == true) {
                        var myurl = "/approve/accomplishments/" + stat + "/" + this.id_accomp_selected + '/a/p/p/r/o/v/e'
                        // await axios
                        this.$inertia.post(myurl, {
                            params: {
                                remarks: this.form.remarks,
                                employee_code: this.form.employee_code,
                                // core_support: this.core_support,
                                monthly_ratings: this.form.monthly_ratings,
                                Average_Point_Core: this.Average_Point_Core,
                                Average_Point_Support: this.Average_Point_Support
                            }
                        });
                        this.hideModal();
                        this.hideModalMonthly();
                        this.hideModalApprove();
                        this.clearFormValues();
                        // .then(() => {
                        //     // Clear the form.remarks after 2 seconds
                        //     setTimeout(() => {
                        //         this.form.remarks = "";
                        //     }, 2000);
                        // });
                    }
                    //     else if(stat==0 && this.emp_status==='1'){
                    //     alert("Return by approver to reviewer!");
                    // }
                }else{
                    alert("Some scores (" + this.unrated_count + ") are invalid!");
                }
            }else{
                if (confirm(text) == true) {
                        var myurl = "/approve/accomplishments/" + stat + "/" + this.id_accomp_selected + '/a/p/p/r/o/v/e'
                        // await axios
                        this.$inertia.post(myurl, {
                            params: {
                                remarks: this.form.remarks,
                                employee_code: this.form.employee_code,
                                // core_support: this.core_support,
                                monthly_ratings: this.form.monthly_ratings,
                                Average_Point_Core: this.Average_Point_Core,
                                Average_Point_Support: this.Average_Point_Support
                            }
                        });
                        this.hideModal();
                        this.hideModalMonthly();
                        this.hideModalApprove();
                        this.clearFormValues();
                        // .then(() => {
                        //     // Clear the form.remarks after 2 seconds
                        //     setTimeout(() => {
                        //         this.form.remarks = "";
                        //     }, 2000);
                        // });
                }
            }



        },
        saveScoresToDB() {
            this.unrated_count=0;
            var acc = "";

            let text = "Are you sure you want to save the IPCR Accomplishment for " + this.emp_month + ", " + this.emp_year +" ?";

            // alert(this.id_accomp_selected)
            // alert("/ipcrtargets/" + ipcr_id + "/"+ this.id+"/delete")/review/approve/
            // var all_are_valid =this.checkIfScoresAreValid();
            // this.form_submitted=true;
            this.Average_Point_Core = this.calculateAverageCore(this.form.monthly_ratings);
            console.log(this.form.monthly_ratings)
            console.log("this.Average_Point_Core:"+this.Average_Point_Core)
            this.Average_Point_Support = this.calculateAverageSupport(this.form.monthly_ratings);
            console.log(this.Average_Point_Core)
            console.log("this.Average_Point_Support:"+this.Average_Point_Support)
            const sanitizedMonthlyRatings = (Array.isArray(this.form.monthly_ratings) ? this.form.monthly_ratings : []).map((item) => ({
                monthly_rating_id: item.monthly_rating_id,
                q1: item.q1,
                q2: item.q2,
                q3: item.q3,
                e1: item.e1,
                e2: item.e2,
                e3: item.e3,
                t1: item.t1,
            }));
            // alert(this.unrated_count);
            // alert("stat: "+stat)
            // if(stat!=2){
            console.log(sanitizedMonthlyRatings)
            if (confirm(text) == true) {
                // /a/p/p/r/o/v/e/save/scores
                var myurl = "/approve/accomplishments/" + 0 + "/" + this.id_accomp_selected + '/a/p/p/r/o/v/e/save/scores'
                // await axios
                // alert(myurl)
                this.$inertia.post(myurl, {
                    params: {
                        remarks: this.form.remarks,
                        employee_code: this.form.employee_code,
                        // core_support: this.core_support,
                        monthly_ratings: sanitizedMonthlyRatings,
                        Average_Point_Core: this.Average_Point_Core,
                        Average_Point_Support: this.Average_Point_Support
                    }
                });


            }


            // }
        },
        submitActionNew(stat) {
            // alert(stat);
            this.unrated_count=0;
            var acc = "";
            if (stat < 1) {
                acc = "return";
            } else if (stat < 2) {
                acc = "review";
            } else if (stat < 3) {
                acc = "approve";
            } else {
                acc = "final approve";
            }
            let text = "Are you sure you want to " + acc + " the IPCR Accomplishment for " + this.emp_month + ", " + this.emp_year +" ?";

            // alert(this.id_accomp_selected)
            // alert("/ipcrtargets/" + ipcr_id + "/"+ this.id+"/delete")/review/approve/
            var all_are_valid =this.checkIfScoresAreValid();
            this.form_submitted=true;
            this.Average_Point_Core = this.calculateAverageCore(this.form.monthly_ratings);
            console.log(this.form.monthly_ratings)
            console.log("this.Average_Point_Core:"+this.Average_Point_Core)
            this.Average_Point_Support = this.calculateAverageSupport(this.form.monthly_ratings);
            console.log(this.Average_Point_Core)
            console.log("this.Average_Point_Support:"+this.Average_Point_Support)
            const sanitizedMonthlyRatings = (Array.isArray(this.form.monthly_ratings) ? this.form.monthly_ratings : []).map((item) => ({
                monthly_rating_id: item.monthly_rating_id,
                q1: item.q1,
                q2: item.q2,
                q3: item.q3,
                e1: item.e1,
                e2: item.e2,
                e3: item.e3,
                t1: item.t1,
            }));
            // alert(this.unrated_count);
            // alert("stat: "+stat)
            if(stat!=2){
                if(all_are_valid || stat<0 || (stat==0 && this.emp_status==='1')){
                    if (confirm(text) == true) {
                        var myurl = "/approve/accomplishments/" + stat + "/" + this.id_accomp_selected + '/a/p/p/r/o/v/e/2'
                        // await axios
                        this.$inertia.post(myurl, {
                            params: {
                                remarks: this.form.remarks,
                                employee_code: this.form.employee_code,
                                // core_support: this.core_support,
                                monthly_ratings: sanitizedMonthlyRatings,
                                Average_Point_Core: this.Average_Point_Core,
                                Average_Point_Support: this.Average_Point_Support
                            }
                        });
                        this.hideModal();
                        this.hideModalMonthly();
                        this.hideModalApprove();
                        this.clearFormValues();

                    }

                }else{
                    alert("Some scores (" + this.unrated_count + ") are invalid!");
                }
            }else{
                if (confirm(text) == true) {
                        var myurl = "/approve/accomplishments/" + stat + "/" + this.id_accomp_selected + '/a/p/p/r/o/v/e'
                        // await axios
                        this.$inertia.post(myurl, {
                            params: {
                                remarks: this.form.remarks,
                                employee_code: this.form.employee_code,
                                // core_support: this.core_support,
                                monthly_ratings: sanitizedMonthlyRatings,
                                Average_Point_Core: this.Average_Point_Core,
                                Average_Point_Support: this.Average_Point_Support
                            }
                        });
                        this.hideModal();
                        this.hideModalMonthly();
                        this.hideModalApprove();
                        this.clearFormValues();
                        // .then(() => {
                        //     // Clear the form.remarks after 2 seconds
                        //     setTimeout(() => {
                        //         this.form.remarks = "";
                        //     }, 2000);
                        // });
                }
            }
        },
        updateLocalMonthlyTarget(column, score, monthly_target_id){
            if (!this.current_key) {
                return;
            }

            const currentDataset = Array.isArray(this.form.monthly_ratings) ? this.form.monthly_ratings : [];
            const cachedDataset = Array.isArray(this.local_monthly_targets[this.current_key])
                ? this.local_monthly_targets[this.current_key]
                : currentDataset;

            const targetRow = cachedDataset.find(item => item.monthly_rating_id === monthly_target_id)
                || currentDataset.find(item => item.monthly_rating_id === monthly_target_id);

            if (targetRow) {
                targetRow[column] = score;
            }

            this.form.monthly_ratings = cachedDataset;
            this.local_monthly_targets[this.current_key] = cachedDataset;
            this.saveStoredMonthlyTargets(this.local_monthly_targets);

            this.Average_Point_Core = this.calculateAverageCore(this.form.monthly_ratings);
            this.Average_Point_Support = this.calculateAverageSupport(this.form.monthly_ratings);
            this.Overall_score = parseFloat((parseFloat(this.Average_Point_Core) * 0.7).toFixed(2)) + parseFloat((parseFloat(this.Average_Point_Support) * 0.3).toFixed(2));

            if (this.unrated_count > 0 && score > 0) {
                this.unrated_count = parseFloat(this.unrated_count) - 1;
            }
        },

        updateScores(column, score, monthly_target_id){
            var myurl = "/approve/accomplishments/score/update/per-click"
            // await axios
            this.Average_Point_Core = this.calculateAverageCore(this.form.monthly_ratings);
            this.Average_Point_Support = this.calculateAverageSupport(this.form.monthly_ratings);
            this.Overall_score =parseFloat((parseFloat(this.Average_Point_Core)*0.7).toFixed(2)) + parseFloat((parseFloat(this.Average_Point_Support)*0.3).toFixed(2));
            this.$inertia.post(myurl, {
                params: {
                    column: column,
                    score: score,
                    monthly_target_id: monthly_target_id,
                    // remarks: this.form.remarks,
                    employee_code: this.form.employee_code,
                    // core_support: this.core_support,
                    // monthly_ratings: this.form.monthly_ratings,
                    // Average_Point_Core: this.Average_Point_Core,
                    // Average_Point_Support: this.Average_Point_Support
                }
            });
            if(this.unrated_count>0 && score>0){
                this.unrated_count=parseFloat(this.unrated_count)-1;
            }
        },
        // VALIDITY CHECKING GROUP
        checkIfScoresAreValid(){
            var all_are_valid = true;
            var mo = this.form.monthly_ratings;
            var count_invalid =0;
            var count_string="";
            mo.forEach(row => {
                // alert("q1: "+this.checkValid(parseFloat(row.q1),'Yes')+" "+row.output);
                // alert("count: "+row.count_daily)
                count_string = "";
                if(this.checkValid(parseFloat(row.q1),'Yes')==false ||
                    this.checkValid(parseFloat(row.q2),'Yes')==false ||
                    this.checkValid(parseFloat(row.q3),'Yes')==false ||
                    this.checkValid(parseFloat(row.e1),row.efficiency1)==false ||
                    this.checkValid(parseFloat(row.e2),row.efficiency2)==false ||
                    this.checkValid(parseFloat(row.e3),row.efficiency3)==false ||
                    this.checkValid(parseFloat(row.t1),row.timeliness)==false){

                        // if(parseFloat(count_invalid)>0){
                        //     all_are_valid=false;
                        // }

                        if(parseFloat(row.count_daily)>0){
                            if(this.checkValid(parseFloat(row.q1),'Yes')==false){
                                count_invalid = parseFloat(count_invalid)+1;
                                // alert(row.output+"q1");
                                count_string = count_string+" q1 "+ this.checkValid(parseFloat(row.q1),'Yes')+" ";
                            }
                            if(this.checkValid(parseFloat(row.q2),'Yes')==false){
                                count_invalid = parseFloat(count_invalid)+1;
                                // alert("q2");
                                count_string = count_string+" q2 "+ this.checkValid(parseFloat(row.q2),'Yes')+" ";
                            }
                            if(this.checkValid(parseFloat(row.q3),'Yes')==false){
                                count_invalid = parseFloat(count_invalid)+1;
                                // alert("q3");
                                count_string = count_string+" q3 "+ this.checkValid(parseFloat(row.q3),'Yes')+" ";
                            }
                            if(this.checkValid(parseFloat(row.e1),row.efficiency1)==false){
                                count_invalid = parseFloat(count_invalid)+1;
                                // alert("e1");
                                count_string = count_string+" e1 "+ this.checkValid(parseFloat(row.e1),'Yes')+" ";
                            }
                            if(this.checkValid(parseFloat(row.e2),row.efficiency2)==false){
                                count_invalid = parseFloat(count_invalid)+1;
                                // alert("e2");
                                count_string = count_string+" e2 "+ this.checkValid(parseFloat(row.e2),'Yes')+" ";
                            }
                            if(this.checkValid(parseFloat(row.e3),row.efficiency3)==false){
                                count_invalid = parseFloat(count_invalid)+1;
                                // alert("e3");
                                count_string = count_string+" e3 "+ this.checkValid(parseFloat(row.e3),'Yes')+" ";
                            }
                            if(this.checkValid(parseFloat(row.t1),row.timeliness)==false){
                                count_invalid = parseFloat(count_invalid)+1;
                                // alert("t1");
                                count_string = count_string+" t1 "+ this.checkValid(parseFloat(row.t1),'Yes')+" ";
                            }
                            // alert("count_invalid: "+count_invalid)
                            // alert(row.performance_measure + " " + row.output + " " +count_string)
                            all_are_valid=false;
                        }
                }

                // alert(row.q1);
            });
            this.unrated_count = count_invalid;
            // alert("all_are_valid: "+all_are_valid)
            return all_are_valid;
        },
        checkValid(score, scored){
            // alert(scored);
            var score=parseFloat(score);
            if(scored=='Yes' || scored!='No'){
                // alert(scored)

                // if(score<1 || score>5){
                //     return false;
                // }
                // if(score === ""){
                //     return false;
                // }
                // if(this.form_submitted && (Number.isNaN(score) || score==='' || score===null || score===undefined || score<1 || score>5)){
                if (Number.isNaN(score) || score === null || score === undefined || score === '' || score < 1 || score > 5) {
                    // this.unrated_count=parseFloat(this.unrated_count)+1;
                    // alert("score is null "+ score)
                    // console.log(" score is null "+score + " to be rated: "+scored)
                    return false;
                }
                // else{
                    // alert("score is not null " +score)
                    // console.log(" score is NOT null " +score + " to be rated&&&: "+scored)
                // }

            }

            return true;
        },
        returnValidStatement(score){
            var score=parseFloat(score);
            if(score>5){
                return "Maximum score is 5!"
            }
            if(this.form_submitted==true && (score==='' || isNaN(score) || score==null || score <1)){
                return "Score is empty"
            }
            // return "No issues found"
        },
        // UPDATE SCORES
        updateCurrentMonthlyAccomplishment() {
            if (this.isUpdating) return;
            this.isUpdating = true;

            // const { empl_id, idsemestral, my_month, e_year } = this.accomp_active_object;

            // 1) Inertia GET request to fetch updated ratings
            // router.get(
            //     `/monthly-target-ratings/ratings-only/${empl_id}/${idsemestral}/${my_month}/${e_year}`,
            //     {},
            //     {
            //     preserveState: true,   // optional: keep local component state
            //     preserveScroll: true,  // optional: keep scroll position
            //     onSuccess: (response) => {
            //         // 2) Load cached data
            //         const cachedTargets = this.loadStoredMonthlyTargets();

            //         // 3) Update only q1..t1 for matching monthly_target_id
            //         const updatedTargets = response.props.monthlyTargets || []; // adjust based on your Inertia response structure

            //         // Iterate over current targets and update if match found in updatedTargets
            //         this.accomp_active_object.targets = this.accomp_active_object.targets.map(target => {
            //         const updated = updatedTargets.find(ut => ut.monthly_target_id === target.monthly_target_id);
            //         if (updated) {
            //             // Update only rating fields (q1, q2, q3, e1, e2, e3, t1)
            //             return {
            //             ...target,
            //             q1: updated.q1 !== undefined ? updated.q1 : target.q1,
            //             q2: updated.q2 !== undefined ? updated.q2 : target.q2,
            //             q3: updated.q3 !== undefined ? updated.q3 : target.q3,
            //             e1: updated.e1 !== undefined ? updated.e1 : target.e1,
            //             e2: updated.e2 !== undefined ? updated.e2 : target.e2,
            //             e3: updated.e3 !== undefined ? updated.e3 : target.e3,
            //             t1: updated.t1 !== undefined ? updated.t1 : target.t1,
            //             };
            //         }
            //         return target;
            //         });

            //         // Optionally update the cache with the fresh data
            //         // (you might want to sync your local cache here)

            //         // Update the needs_updating flag
            //         this.needs_updating = false;

            //         // Show a success message (optional)
            //         // this.flash('Ratings updated successfully', 'success');
            //     },
            //     onError: (errors) => {
            //         console.error('Failed to update ratings', errors);
            //         // Optionally show an error message
            //     },
            //     onFinish: () => {
            //         this.isUpdating = false;
            //     }
            //     }
            // );
        },
        // CLEAR VALUES
        clearFormValues() {
            this.form.type = "";
            this.form.remarks = "";
            this.form.ipcr_semestral_id = "";
            this.form.employee_code = "";
            this.form.ipcr_monthly_accomplishment_id = "";
            this.core_support = [];
        },
        async showModal2(my_id, empl_id, e_name, e_year, e_sem, e_stat) {
            this.emp_name = e_name;
            this.emp_year = e_year;
            this.emp_sem = e_sem;
            this.emp_status = e_stat;
            this.emp_sem_id = my_id;
            this.empl_id = empl_id;
            this.unrated_count=0;
            // alert('ipcr_sem: '+my_id+' emp_code: '+empl_id)
            await axios.get("/ipcrtargets/get/ipcr/targets/2", {
                params: {
                    sem_id: my_id,
                    empl_id: empl_id
                }
            }).then((response) => {
                this.ipcr_targets = response.data;
            }).catch((error) => {
                console.error(error);
            });
            this.displayModal2 = true;
            alert(this.unrated_count)
        },
        parseQuantity(quantarr) {
            // Remove brackets and split by commas, then convert to numbers
            const cleanedString = quantarr.replace(/[\[\]]/g, '');
            const numberArray = cleanedString.split(',').map(Number);
            //this.length = numberArray[0].quantity.length
            return numberArray;
        },
        submitActionProb(stat) {
            //alert(stat);
            var acc = "";
            if (stat < 2) {
                acc = "review";
            } else {
                acc = "approve";
            }
            let text = "Are you sure you want to " + acc + " the IPCR Target?";
            // alert("/ipcrtargets/" + ipcr_id + "/"+ this.id+"/delete")
            if (confirm(text) == true) {
                this.$inertia.post("/review/approve/" + stat + "/" + this.emp_sem_id + "/probationary");
            }
            this.hideModal2();
        },
        showModalDaily() {
            this.displayModalDaily = true;
        },
        showModal3() {
            // alert("empl_id: " + this.empl_id + " id: " + this.id_accomp_selected + " e_sem: " + this.emp_sem);

            if (this.emp_sem === "1" || this.emp_sem === "2") {
                this.form.type = "ipcr_semestrals";
            } else {
                this.form.type = "probationary/temporary"
            }
            this.form.ipcr_semestral_id = this.emp_sem_id
            this.form.employee_code = this.empl_id
            this.hideModal2()
            this.hideModal()
            this.hideModalDaily()
            // alert("ipcr_semestral_id: " + this.form.ipcr_semestral_id +
            //     " ipcr_semestral_id: " + this.form.ipcr_semestral_id +
            //     " ipcr_semestral_id: " + this.form.ipcr_semestral_id)
            this.displayModal3 = true
        },
        hideModal3() {
            this.displayModal3 = false;
        },
        hideModalDaily() {
            this.displayModalDaily = false;
        },
        submitReturnReason() {
            alert("Type: " + this.form.type + "; ipcr_semestral_id: " +
                this.form.ipcr_semestral_id + "; employee_code: " +
                this.form.employee_code + "; remarks: " +
                this.form.remarks)
            let text = "Are you sure you want to return this IPCR?";

            if (confirm(text) == true) {
                if (this.form.remarks) {
                    //this.$inertia.post("/return/remarks" + id+"/"+this.idmfo);
                    this.form.post("/return/accomplishments/remarks", this.form);
                } else {
                    alert("Input remarks!")
                }
            }
            this.hideModal()
            this.hideModal2()
            this.cancelReason()

        },
        cancelReason() {
            this.hideModal3()
            this.form.remarks = "";
            this.form.type = "";
            this.form.ipcr_semestral_id = "";
            this.form.employee_code = "";
        },
        QuantityRate(id, quantity, target) {
            var result;
            if (id == 1) {
                var total = quantity / target * 100
                if (total >= 130) {
                    result = "5"
                } else if (total <= 129 && total >= 115) {
                    result = "4"
                } else if (total <= 114 && total >= 90) {
                    result = "3"
                } else if (total <= 89 && total >= 51) {
                    result = "2"
                } else if (total <= 50) {
                    result = "1"
                } else
                    result = ""
            } else if (id == 2) {
                if (total = 100) {
                    result = 5
                } else {
                    result = 2
                }
            }
            return result;
        },

        QuantityType(id) {
            var result;
            if (id == 1) {
                result = "TO BE RATED"
            } else {
                result = "ACCURACY RULE (100%=5,2 if less than 100%)"
            }
            return result;
        },
        QualityType(id) {
            var result;
            if (id == 1) {
                result = "NO. OF ERROR"
            } else if (id == 2) {
                result = "AVE. FEEDBACK"
            } else if (id == 3) {
                result = "NOT TO BE RATED"
            } else if (id == 4) {
                result = "ACCURACY RULE"
            }
            return result;
        },
        AverageRate(QuantityID, QualityID, quantity, target, total, quality) {
            var Quantity = this.QuantityRate(QuantityID, quantity, target)
            var Quality = this.QualityRate(QualityID, quality, total)
            var Timeliness = 0
            var Average = (parseFloat(Quantity) + parseFloat(Quality) + parseFloat(Timeliness)) / 3
            return this.format_number_conv(Average, 2, true)
            // return this.format_number_conv
        },
        getPercentQuantity(total_quantity, monthly_target) {
            var score = 0;
            var my_score = "";
            if (monthly_target == 0) {
                my_score = "0";
            } else {
                score = total_quantity / monthly_target;
                score = score * 100;
                my_score = this.format_number_conv(score, 2, true);
            }
            return my_score;
        },
        viewDailyAccomplishments(emp_code, mo_val, yval) {
            // alert(this.mo_val);
            //var office_ind = document.getElementById("selectOffice").selectedIndex;

            // this.office =this.auth.user.office.office;
            // var pg_head = this.functions.DEPTHEAD;
            // var forFFUNCCOD = this.auth.user.office.department_code;
            this.my_link = this.viewlink(emp_code, mo_val, yval);

            this.showModalDaily();
        },
        async loadScores(empl_id, idsemestral, my_month, e_year) {
            const storageKey = empl_id + '/' + idsemestral + '/' + my_month + '/' + e_year;
            const shouldReload = confirm('This will reload the scores from the server. Any unsaved changes in the current modal will be overwritten. Continue?');

            if (!shouldReload) {
                return;
            }

            const cachedMonthlyTargets = this.loadStoredMonthlyTargets();

            delete cachedMonthlyTargets[storageKey];
            this.isLoading=true;
            try {
                const response = await axios.get(`/monthly-target-ratings/${empl_id}/${idsemestral}/${my_month}/${e_year}`);
                const freshScores = response.data;

                cachedMonthlyTargets[storageKey] = freshScores;
                this.local_monthly_targets = cachedMonthlyTargets;
                this.saveStoredMonthlyTargets(cachedMonthlyTargets);

                if (this.current_key === storageKey) {
                    this.form.monthly_ratings = freshScores;
                    this.Average_Point_Core = this.calculateAverageCore(this.form.monthly_ratings);
                    this.Average_Point_Support = this.calculateAverageSupport(this.form.monthly_ratings);
                    this.Overall_score = parseFloat((parseFloat(this.Average_Point_Core) * 0.7).toFixed(2)) + parseFloat((parseFloat(this.Average_Point_Support) * 0.3).toFixed(2));
                }
                this.isLoading=false;
                this.needs_updating = false;
                return freshScores;
            } catch (error) {
                this.isLoading=false;
                console.error(error);
                throw error;
            }

        },
        viewlink(username, mo_val, yval) {
            //var linkt ="abcdefghijklo534gdmoivndfigudfhgdyfugdhfugidhfuigdhfiugmccxcxcxzczczxczxczxcxzc5fghjkliuhghghghaaa555l&&&&-";
            // var date_from =
            var linkt = "http://";
            var date_from = new Date(yval, mo_val - 1, 1).toISOString().split('T')[0];
            var date_to = new Date(yval, mo_val, 0).toISOString().split('T')[0];

            var dateObj = new Date(date_from);
            dateObj.setDate(dateObj.getDate() + 1);
            var nextDay = dateObj.toISOString().split('T')[0];

            var dateObjTo = new Date(date_to);
            dateObjTo.setDate(dateObjTo.getDate() + 1);
            var nextDayTo = dateObjTo.toISOString().split('T')[0];

            // console.log('next day: ' + nextDayTo);
            var jasper_ip = this.jasper_ip;
            // var jasper_link = 'jasperserver/flow.html?pp=u%3DJamshasadid%7Cr%3DManager%7Co%3DEMEA%2CSales%7Cpa1%3DSweden&_flowId=viewReportFlow&_flowId=viewReportFlow&ParentFolderUri=%2Freports%2FIPCR%2FDaily_Accomplishment&reportUnit=%2Freports%2FIPCR%2FDaily_Accomplishment%2FIPCR_Daily&standAlone=true&decorate=no&output=pdf';

            var jasper_link = 'jasperserver/flow.html?pp=u%3DJamshasadid%7Cr%3DManager%7Co%3DEMEA%2CSales%7Cpa1%3DSweden&_flowId=viewReportFlow&_flowId=viewReportFlow&ParentFolderUri=%2Freports%2FIPCR%2FDaily_Accomplishment&reportUnit=%2Freports%2FIPCR%2FDaily_Accomplishment%2FIPCR_Daily&standAlone=true&decorate=no&output=pdf';
            var params = '&username=' + username + '&date_from=' + nextDay + '&date_to=' + nextDayTo;
            // alert(nextDay);
            var linkl = linkt + jasper_ip + jasper_link + params;
            return linkl;
        },
        async showModalMonthly(empl_id, e_year, idsemestral, my_month, sem, employee_name, office, division,
            immediate, next_higher, e_stat, pos, accomp_id, emp_type, accomp_object) {
            // /monthly/accomplishments / object / { emp_code } / { semt } / { year } / { ipcr_semestral_id } / { month }
            // alert(accomp_object.pending_count+ " coaching_reports" + accomp_object.coaching_reports)
            // GETTING MONTH NAME*******************************************
            this.emp_month_num = my_month;
            var month_word = this.getMonthName(my_month)
            if(parseFloat(accomp_object.sem)>1 && parseFloat(my_month)<7){
                month_word =this.getMonthName(parseFloat(my_month)+6)
            }

            // DECLARING Redirect URL
            var redirect_url ='/coaching-report/create?year='+e_year+'&month='+month_word+
                '&emp_code='+empl_id+'&src=rev';

            // alert(redirect_url);
            // REDIRECTING USERS TO COACHING REPORT
            // alert(accomp_object.pending_count +" pending count")
            if (accomp_object.pending_count == 0 && accomp_object.coaching_reports == 0) {
                if(parseFloat(e_year)==2026){
                    if(parseFloat(sem)>1)
                    {
                        const shouldRedirect = confirm('You are required to make one coaching report for each employee every semester. Do you want to continue?');
                        if (shouldRedirect) {
                            // '/coaching-report/monthly'
                            this.$inertia.get(redirect_url, {}, {
                                preserveScroll: true,
                                preserveState: true,
                                replace: true,
                            });
                        }
                        return;
                    }
                }

            }

            this.isLoading=true;
            this.emp_status = e_stat;
            if(e_stat==0){
                // alert(e_stat);
                this.displayModalMonthly = true;
            }else{
                // alert("not 0 but: "+e_stat);
                this.displayModalApprove = true;
            }

            // DECLARING LOCAL STORAGE KEY
            const storageKey = empl_id + '/' + idsemestral + '/' + my_month + '/' + e_year;
            this.current_key=storageKey;
            let cachedMonthlyTargets = this.loadStoredMonthlyTargets();
            // alert(storageKey)
            // LOADING STORED MONTHLY TARGETS
            this.local_monthly_targets = cachedMonthlyTargets;
            this.emp_sem_id = idsemestral;
            this.isLoading=true;
            this.emp_status = e_stat;
            if(e_stat==0){
                // alert(e_stat);
                this.displayModalMonthly = true;
            }else{
                // alert("not 0 but: "+e_stat);
                this.displayModalApprove = true;
            }

            this.emp_type=emp_type;
            // let url = '/calculate-total/accomplishments/monthly/' + my_month + '/' + e_year + '/' + empl_id + '/' + idsemestral;
            this.emp_name = employee_name;
            this.imm_id = immediate;
            this.next_id = next_higher;
            this.emp_office = office;
            this.emp_division = division;
            this.emp_sem = sem;
            this.emp_year = e_year;

            this.emp_position = pos;
            this.form.ipcr_monthly_accomplishment_id = accomp_id;
            this.id_accomp_selected = accomp_id;
            this.form.employee_code = empl_id;
            this.emp_month = this.getMonthName(my_month);

            if (cachedMonthlyTargets[storageKey]) {
                this.form.monthly_ratings = cachedMonthlyTargets[storageKey];
                this.needs_updating=true
            } else {
                this.needs_updating=false
                let url = '/monthly-target-ratings/' + empl_id + '/'+idsemestral+'/'+my_month+ '/'+e_year;

                await axios.get(url).then((response) => {
                    this.form.monthly_ratings = response.data;
                    cachedMonthlyTargets[storageKey] = response.data;
                    this.local_monthly_targets = cachedMonthlyTargets;
                    this.saveStoredMonthlyTargets(cachedMonthlyTargets);
                });
            }
            this.isLoading = false;
            this.accomp_active_object=accomp_object;
            this.Average_Point_Core = this.calculateAverageCore(this.form.monthly_ratings);
            this.Average_Point_Support = this.calculateAverageSupport(this.form.monthly_ratings);
            this.Overall_score =parseFloat((parseFloat(this.Average_Point_Core)*0.7).toFixed(2)) + parseFloat((parseFloat(this.Average_Point_Support)*0.3).toFixed(2));
            this.unrated_count=0;
        },
        loadStoredMonthlyTargets() {
            if (typeof window === 'undefined') {
                return {};
            }

            try {
                const savedTargets = window.localStorage.getItem('local_monthly_targets');
                if (!savedTargets) {
                    return {};
                }

                const parsed = JSON.parse(savedTargets);
                return parsed && typeof parsed === 'object' ? parsed : {};
            } catch (error) {
                console.error('Unable to load monthly targets from local storage:', error);
                return {};
            }
        },
        saveStoredMonthlyTargets(data) {
            if (typeof window === 'undefined') {
                return;
            }

            try {
                window.localStorage.setItem('local_monthly_targets', JSON.stringify(data));
            } catch (error) {
                console.error('Unable to save monthly targets to local storage:', error);
            }
        },
        hideModalMonthly() {
            this.displayModalMonthly = false;
            this.accomp_visible = true;
            this.form_submitted=false;
        },
        hideModalApprove() {
            this.displayModalApprove = false;
            this.accomp_visible = true;
            this.form_submitted=false;
        },
        toggle(id, i) {
            // alert(this.data.length);
            // for (var x = 0; x < this.data.length; x++) {
            //     this.$('#collapse-b' + x).removeClass('show');
            // }
            const index = this.opened.indexOf(id);
            if (index > -1) {
                // this.opened.splice(index, 1)
            } else {
                this.opened = [];
                this.opened.push(id)
            }
            // alert(this.show);
            setTimeout(() => {
                // alert(this.show);
                for (var t = 0; t < this.data.length; t++) {
                    if (i != t) {
                        this.show[t] = false
                    }

                }
                this.show[i] = !this.show[i];
            }, 100);
        },
        quality(score, quality_error) {
            var result = 0;
            if (quality_error == 1) {
                result = score;
            } else if (quality_error == 2) {
                result = Math.floor(score, 0)
            } else if (quality_error == 3) {
                result = 0
            } else if (quality_error == 4) {
                result = Math.floor(score, 0)
            }
            return result;
        },
        quality_score(score, quality_error) {
            var result = 0;
            if (quality_error == 1) {
                if (score == 0) {
                    result = 0
                } else if (score >= 0.01 && score <= 1) {
                    result = 1
                } else if (score >= 1.01 && score <= 2) {
                    result = 2
                } else if (score >= 2.01 && score <= 3) {
                    result = 3
                } else if (score >= 3.01 && score <= 4) {
                    result = 4
                } else if (score >= 4.01 && score <= 5) {
                    result = 5
                } else if (score >= 6.01 && score <= 6) {
                    result = 6
                } else if (score >= 6.01 && score <= 7) {
                    result = 7
                } else if (score >= 7.01 && score <= 8) {
                    result = 8
                } else if (score >= 8.01 && score <= 9) {
                    result = 9
                } else if (score >= 9.01 && score <= 10) {
                    result = 10
                } else if (score >= 10.01 && score <= 11) {
                    result = 11
                } else if (score >= 11.01 && score <= 12) {
                    result = 12
                } else if (score >= 12.01 && score <= 13) {
                    result = 13
                } else if (score >= 13.01 && score <= 14) {
                    result = 14
                } else if (score >= 14.01 && score <= 15) {
                    result = 15
                }
            } else if (quality_error == 2) {
                result = Math.floor(score, 0)
            } else if (quality_error == 3) {
                result = 0;
            } else if (quality_error == 4) {
                result = Math.floor(score, 0)
            }

            return result;

        },
        QuantityRate(id, quantity, target) {
            var result;

            if (id == 1) {
                var total = Math.round((quantity / target) * 100)
                if (total >= 130) {
                    result = "5"
                } else if (total <= 129 && total >= 115) {
                    result = "4"
                } else if (total <= 114 && total >= 90) {
                    result = "3"
                } else if (total <= 89 && total >= 51) {
                    result = "2"
                } else if (total <= 50) {
                    result = "1"
                } else
                    result = ""
            } else if (id == 2) {
                var total = Math.round((quantity / target) * 100)
                // alert(total);
                if (total == 100) {
                    result = 5
                } else {
                    // alert(total)
                    result = 2
                }
            }
            return result;
        },
        QualityRate(id, total) {
            var result;
            if (id == 1) {
                if (total == 0) {
                    result = "5"
                } else if (total >= .01 && total <= 2.99) {
                    result = "4"
                } else if (total >= 3 && total <= 4.99) {
                    result = "3"
                } else if (total >= 5 && total <= 6.99) {
                    result = "2"
                } else if (total >= 7) {
                    result = "1"
                }
            } else if (id == 2) {
                if (total == 5) {
                    result = "5"
                } else if (total >= 4 && total <= 4.99) {
                    result = "4"
                } else if (total >= 3 && total <= 3.99) {
                    result = "3"
                } else if (total >= 2 && total <= 2.99) {
                    result = "2"
                } else if (total >= 1 && total <= 1.99) {
                    result = "1"
                } else {
                    result = "0"
                }
            } else if (id == 3) {
                result = "0"
            } else if (id == 4) {
                if (total >= 1) {
                    result = "2"
                } else {
                    result = "5"
                }
            }
            return result;
        },
        QuantityType(id) {
            var result;
            if (id == 1) {
                result = "TO BE RATED"
            } else {
                result = "ACCURACY RULE (100%=5,2 if less than 100%)"
            }
            return result;
        },
        QualityType(id) {
            var result;
            if (id == 1) {
                result = "NO. OF ERROR"
            } else if (id == 2) {
                result = "AVE. FEEDBACK"
            } else if (id == 3) {
                result = "NOT TO BE RATED"
            } else if (id == 4) {
                result = "ACCURACY RULE"
            }
            return result;
        },
        AverageRate(QuantityID, QualityID, quantity, target, total, TimeRating, type) {

            var Quantity = this.QuantityRate(QuantityID, quantity, target)
            var Quality = this.QualityRate(QualityID, total)
            var Timeliness = TimeRating
            var Average = (parseFloat(Quantity) + parseFloat(Quality) + parseFloat(Timeliness)) / 3


            return this.format_number_conv(Average, 2, true)
            // return this.format_number_conv
        },
        AverageRating(QuantityRatings, QualityRatings, TimeRatings) {

            var ratings = [parseFloat(QuantityRatings), parseFloat(QualityRatings), parseFloat(TimeRatings)];

            var nonZeroRatings = ratings.filter(rating => rating !== 0);

            if (nonZeroRatings.length === 0) {
                return 0; // or any default value when all ratings are zero
            }
            var average = nonZeroRatings.reduce((sum, rating) => sum + rating, 0) / nonZeroRatings.length;

            return this.format_number_conv(average, 2, true);
        },
        // calculateAverageCore() {
        //     // AverageRate(dat.quantity_type, dat.quality_error, dat.TotalQuantity, dat.month,
        //     //     dat.quality_average, dat.ipcr_type)
        //     let sum = 0;
        //     let num_of_data = 0;
        //     let average = 0;
        //     if (Array.isArray(this.monthly_api)) {
        //         this.monthly_api.forEach(item => {
        //             if (item.ipcr_type === 'Core Function') {
        //                 // var val = this.AverageRating(item.month === 0 || item.month === null ?
        //                 //     this.QuantityRate(item.quantity_type, item.TotalQuantity, 1) : this.QuantityRate(item.quantity_type, item.TotalQuantity, item.month),
        //                 //     this.QualityRate(item.quality_error, item.quality_average),
        //                 //     item.TimeRating == "" ? 0 : item.TimeRating);
        //                 // alert(val);
        //                 var val= this.AverageRating(item.month === 0 || item.month === null ? this.QuantityRate(item.quantity_type, item.TotalQuantity, 1) : this.QuantityRate(item.quantity_type, item.TotalQuantity, item.month), this.QualityRate(item.quality_error, this.quality_score(item.total_quality,item.quality_error)), item.TimeRating == "" ? 0 : item.TimeRating);
        //                 num_of_data += 1;
        //                 sum += parseFloat(val);
        //                 console.log(sum);
        //                 average = sum / num_of_data
        //             }
        //         });
        //     }
        //     this.Average_Point_Core = average.toFixed(2);

        //     return this.Average_Point_Core;
        // },
        // calculateAverageSupport() {

        //     let sum = 0;
        //     let num_of_data = 0;
        //     let average = 0;
        //     if (Array.isArray(this.monthly_api)) {
        //         this.monthly_api.forEach(item => {
        //             if (item.ipcr_type === 'Support Function') {
        //                 var val = this.AverageRating(item.month === 0 || item.month === null ? this.QuantityRate(item.quantity_type, item.TotalQuantity, 1) : this.QuantityRate(item.quantity_type, item.TotalQuantity, item.month), this.QualityRate(item.quality_error, this.quality_score(item.total_quality,item.quality_error)), item.TimeRating == "" ? 0 : item.TimeRating);
        //                 num_of_data += 1;
        //                 sum += parseFloat(val);
        //                 average = sum / num_of_data
        //             }
        //         });
        //     }
        //     this.Average_Point_Support = average.toFixed(2);
        // },
        getAdjectivalScore(Core, Support) {
            var result = 0;
            var result = Math.round((Core + Support) * 100) / 100;
            return result;
        },
        getAdjectivalRating(Score) {
            var result = ""
            if (Score >= 4.51 && Score <= 5.00) {
                result = "Outstanding"
            } else if (Score >= 3.51 && Score <= 4.50) {
                result = "Very Satisfactory"
            } else if (Score >= 2.51 && Score <= 3.50) {
                result = "Satisfactory"
            } else if (Score >= 1.51 && Score <= 2.50) {
                result = "Unsatisfactory"
            } else if (Score >= 1.00 && Score <= 1.50) {
                result = "Poor"
            }

            return result;
        },
    }
};
</script>
<style>
.row-centered {
    text-align: center;
}

.col-centered {
    display: inline-block;
    float: none;
    text-align: left;
    margin-right: -4px;
}

.pos {
    position: top;
    top: 240px;
}

.link-button {
  background: none;
  border: none;
  color: blue;
  text-decoration: underline;
  cursor: pointer;
  font-size: 16px;
  padding: 0;
}

.link-button:hover {
  color: darkblue;
}

.square-input {
    width: 40px;   /* Adjust as needed */
    height: 30px;  /* Same as width for a square */
    border-radius: 0; /* Ensures sharp edges */
    border: 1px solid #ccc;
    text-align: center;
}

.fixed-table {
  table-layout: fixed;
  width: 100%;
}
select:disabled {
  background-color: #1D2125FF; /* Tailwind's gray-300 */
  color: #15181DFF;            /* Tailwind's gray-600 */
  cursor: not-allowed;
}

</style>
