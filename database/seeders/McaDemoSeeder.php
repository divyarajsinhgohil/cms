<?php

namespace Database\Seeders;

use App\Models\AdmissionApplication;
use App\Models\AssignmentSubmission;
use App\Models\Attendance;
use App\Models\Complaint;
use App\Models\Course;
use App\Models\CourseSyllabus;
use App\Models\Department;
use App\Models\ExamMark;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\HostelRoom;
use App\Models\LeaveRequest;
use App\Models\Notice;
use App\Models\Outpass;
use App\Models\ResultCollection;
use App\Models\RoomAllotment;
use App\Models\Section;
use App\Models\SiteSetting;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudyMaterial;
use App\Models\Subject;
use App\Models\Timetable;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Complete demo data for the MCA course, with every field of every record filled in:
 * faculty, the 4-semester curriculum, two student batches (Semester 1 and Semester 3)
 * split into sections, fees, attendance, exam marks, result collection, the weekly
 * timetable, study material and assignments, syllabi, notices, hostel, staff leave,
 * complaints and admission applications.
 *
 * File fields (photos, notes, syllabi, submissions, documents) point at real files that
 * this seeder generates on the public disk, so every download and image link works.
 *
 * Needs the base demo data (DatabaseSeeder) first. Safe to run more than once: records
 * are matched on their natural keys and rows that already exist are kept as they are.
 *
 *   php artisan db:seed --class=McaDemoSeeder
 */
class McaDemoSeeder extends Seeder
{
    /** Avatar background colours, taken from the Harivandana palette. */
    private const COLOURS = [
        [78, 42, 132], [167, 96, 154], [45, 23, 78], [19, 160, 195],
        [75, 168, 88], [217, 39, 145], [241, 168, 38], [98, 70, 160],
    ];

    private string $passwordHash;
    private User $admin;
    private Department $department;
    private Course $mca;

    /** @var array<string, User> faculty users keyed by initials */
    private array $staff = [];

    /** @var array<string, StaffProfile> faculty profiles keyed by initials */
    private array $profiles = [];

    /** @var array<string, Subject> keyed by subject code */
    private array $subjects = [];

    /** @var array<string, Student> students added by this seeder, keyed by first name */
    private array $students = [];

    public function run(): void
    {
        $this->passwordHash = Hash::make('password');

        DB::transaction(function () {
            $this->baseRecords();
            $this->faculty();
            $this->curriculum();
            $this->studentsAndSections();
            $this->fees();
            $this->attendance();
            $this->examMarks();
            $this->resultCollections();
            $this->timetable();
            $this->studyMaterial();
            $this->syllabi();
            $this->notices();
            $this->hostel();
            $this->staffLeave();
            $this->complaints();
            $this->admissionApplications();
            $this->completeBaseSeedRecords();
            $this->collegeIdentity();
        });
    }

    // ---------------------------------------------------------------------------------
    // Course, faculty and curriculum
    // ---------------------------------------------------------------------------------

    private function baseRecords(): void
    {
        $this->admin = User::where('role', 'management')->orderBy('id')->firstOrFail();

        $this->department = Department::firstOrCreate(['code' => 'MCA'], [
            'name' => 'Master of Computer Applications',
            'head_of_department' => 'Dr. Alan Turing',
        ]);

        $this->mca = Course::firstOrCreate(['code' => 'MCA'], [
            'department_id' => $this->department->id,
            'name' => 'Master of Computer Applications (MCA)',
            'duration_years' => 2,
        ]);

        FeeStructure::firstOrCreate(['course_id' => $this->mca->id], [
            'academic_year' => '2026-2027',
            'tuition_fee' => 60000,
            'exam_fee' => 5000,
            'library_fee' => 3000,
            'other_fee' => 2000,
            'total_amount' => 70000,
        ]);
    }

    private function faculty(): void
    {
        // The existing demo faculty member: fill the profile fields the base seed left blank.
        $sarah = User::where('email', 'faculty@cms.edu')->first();
        if ($sarah) {
            $profile = StaffProfile::firstOrCreate(['user_id' => $sarah->id], [
                'department_id' => $this->department->id,
                'employee_id' => 'EMP-MCA-001',
                'designation' => 'Associate Professor',
                'qualification' => 'Ph.D. in Computer Science',
                'joining_date' => '2020-08-15',
            ]);
            $this->fillBlank($profile, [
                'address' => '7, Silver Oak Apartments, Indira Circle, University Road, Rajkot - 360005',
                'work_field' => 'Computer Science',
                'salary' => 84000,
            ]);
            $profile->courses()->syncWithoutDetaching([$this->mca->id]);
            $this->staff['SJ'] = $sarah;
            $this->profiles['SJ'] = $profile;
        }

        $bcaId = Course::where('code', 'BCA')->value('id');

        $faculty = [
            'NJ' => ['Dr. Nilesh Joshi', 'nilesh.joshi@cms.edu', '+91 98765 71001', 'EMP-MCA-002', 'Associate Professor',
                'Ph.D. (Computer Science), M.C.A.', '14, Shanti Niketan Society, Kalawad Road, Rajkot - 360005', 88000, '2014-06-16', true],
            'HP' => ['Prof. Hetal Patel', 'hetal.patel@cms.edu', '+91 98765 71002', 'EMP-MCA-003', 'Assistant Professor',
                'M.Tech (Computer Engineering), GATE qualified', 'B-12, Krishna Park, 150 Feet Ring Road, Rajkot - 360007', 64000, '2017-07-03', true],
            'KV' => ['Prof. Kiran Vaghela', 'kiran.vaghela@cms.edu', '+91 98765 71003', 'EMP-MCA-004', 'Assistant Professor',
                'M.C.A., UGC-NET (Computer Science)', '22, Ambika Township, Mavdi Main Road, Rajkot - 360004', 56000, '2019-06-24', false],
            'DT' => ['Prof. Dhruvi Trivedi', 'dhruvi.trivedi@cms.edu', '+91 98765 71004', 'EMP-MCA-005', 'Guest Faculty',
                'M.Sc. (Information Technology)', '5, Gayatri Nagar, Raiya Road, Rajkot - 360007', 36000, '2023-07-10', false],
        ];

        $i = 0;
        foreach ($faculty as $code => [$name, $email, $phone, $employeeId, $designation, $qualification, $address, $salary, $joined, $teachesBca]) {
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => $this->passwordHash,
                'role' => 'staff',
                'phone' => $phone,
                'avatar' => $this->avatar("avatars/staff/{$employeeId}.png", $name, $i++),
                'must_change_password' => false,
            ]);

            $profile = StaffProfile::firstOrCreate(['employee_id' => $employeeId], [
                'user_id' => $user->id,
                'department_id' => $this->department->id,
                'designation' => $designation,
                'qualification' => $qualification,
                'address' => $address,
                'work_field' => 'Computer Science',
                'salary' => $salary,
                'joining_date' => $joined,
            ]);
            $profile->courses()->syncWithoutDetaching(array_filter([$this->mca->id, $teachesBca ? $bcaId : null]));

            $this->staff[$code] = $user;
            $this->profiles[$code] = $profile;
        }
    }

    private function curriculum(): void
    {
        // code => [semester, name, credits, teacher initials]
        $subjects = [
            'MCA101' => [1, 'Object Oriented Programming with Java', 4, 'NJ'],
            'MCA102' => [1, 'Data Structures & Algorithms', 4, 'HP'],
            'MCA103' => [1, 'Relational Database Management Systems', 4, 'SJ'],
            'MCA104' => [1, 'Computer Networks', 3, 'KV'],
            'MCA105' => [1, 'Discrete Mathematics & Statistics', 3, 'DT'],
            'MCA201' => [2, 'Python Programming', 4, 'KV'],
            'MCA202' => [2, 'Operating Systems & Linux', 4, 'NJ'],
            'MCA203' => [2, 'Software Engineering', 3, 'DT'],
            'MCA204' => [2, 'Web Technologies (HTML, CSS, JavaScript)', 4, 'HP'],
            'MCA205' => [2, 'Design & Analysis of Algorithms', 3, 'NJ'],
            'MCA301' => [3, 'Web Application Development with Laravel', 4, 'SJ'],
            'MCA302' => [3, 'Advanced Database Management Systems', 4, 'SJ'],
            'MCA303' => [3, 'Cloud Computing & DevOps', 3, 'KV'],
            'MCA304' => [3, 'Machine Learning', 4, 'NJ'],
            'MCA305' => [3, 'Mobile Application Development (Android)', 3, 'DT'],
            'MCA401' => [4, 'Major Project & Dissertation', 8, 'NJ'],
            'MCA402' => [4, 'Cyber Security', 3, 'KV'],
            'MCA403' => [4, 'Big Data Analytics', 3, 'HP'],
        ];

        foreach ($subjects as $code => [$semester, $name, $credits, $teacher]) {
            $teacherId = ($this->staff[$teacher] ?? $this->staff['NJ'])->id;
            $subject = Subject::firstOrCreate(['code' => $code], [
                'course_id' => $this->mca->id,
                'semester' => $semester,
                'name' => $name,
                'credits' => $credits,
                'teacher_id' => $teacherId,
            ]);
            $this->fillBlank($subject, ['teacher_id' => $teacherId]);
            $this->subjects[$code] = $subject;
        }
    }

    // ---------------------------------------------------------------------------------
    // Students
    // ---------------------------------------------------------------------------------

    private function studentsAndSections(): void
    {
        $sections = [];
        foreach ([1 => ['A' => 'KV', 'B' => 'DT'], 3 => ['A' => 'SJ', 'B' => 'HP']] as $semester => $names) {
            foreach ($names as $name => $teacher) {
                $teacherProfileId = ($this->profiles[$teacher] ?? $this->profiles['NJ'])->id;
                $section = Section::firstOrCreate(
                    ['course_id' => $this->mca->id, 'semester' => $semester, 'name' => $name],
                    ['capacity' => 30, 'class_teacher_id' => $teacherProfileId]
                );
                $this->fillBlank($section, ['class_teacher_id' => $teacherProfileId]);
                $sections[$semester][] = $section;
            }
        }

        // key => [name, gender, date of birth, address, guardian name]
        $batches = [
            3 => [2025, [
                'aarav' => ['Aarav Desai', 'Male', '2002-03-11', 'B-204, Shivam Residency, 150 Feet Ring Road, Rajkot - 360007', 'Mahesh Desai'],
                'krisha' => ['Krisha Mehta', 'Female', '2002-07-22', '12, Panchvati Society, University Road, Rajkot - 360005', 'Jayesh Mehta'],
                'parth' => ['Parth Raval', 'Male', '2001-12-05', 'Plot 45, Gokuldham, Nana Mava Road, Rajkot - 360004', 'Bharat Raval'],
                'riya' => ['Riya Kotecha', 'Female', '2002-01-30', '9, Amrapali Park, Raiya Road, Rajkot - 360007', 'Hitesh Kotecha'],
                'dev' => ['Dev Chauhan', 'Male', '2002-09-14', 'Near S.T. Bus Stand, Station Road, Gondal - 360311', 'Vijaysinh Chauhan'],
                'nidhi' => ['Nidhi Solanki', 'Female', '2001-11-02', 'Street 3, Bhaktinagar Society, Rajkot - 360002', 'Rameshbhai Solanki'],
                'harsh' => ['Harsh Dave', 'Male', '2002-05-19', '21, Sardarnagar, Ravapar Road, Morbi - 363641', 'Ketan Dave'],
                'pooja' => ['Pooja Makwana', 'Female', '2002-08-08', '44, Shakti Society, Kuvadva Road, Rajkot - 360003', 'Dineshbhai Makwana'],
            ]],
            1 => [2026, [
                'yash' => ['Yash Bhatt', 'Male', '2003-04-02', '17, Jalaram Plot, Jamnagar Road, Rajkot - 360006', 'Pankaj Bhatt'],
                'diya' => ['Diya Parmar', 'Female', '2003-10-27', 'Opp. Town Hall, M.G. Road, Junagadh - 362001', 'Mukesh Parmar'],
                'meet' => ['Meet Kanani', 'Male', '2003-06-15', '34, Patel Nagar, Lathi Road, Amreli - 365601', 'Suresh Kanani'],
                'hetvi' => ['Hetvi Rathod', 'Female', '2003-02-09', '8, Ambika Township, Mavdi, Rajkot - 360004', 'Alpesh Rathod'],
                'jay' => ['Jay Zala', 'Male', '2003-08-30', 'Navagadh, Station Road, Jetpur - 360370', 'Dilipsinh Zala'],
                'khushi' => ['Khushi Vyas', 'Female', '2003-12-12', '56, Laxminagar Main Road, Rajkot - 360004', 'Nirav Vyas'],
                'om' => ['Om Sorathiya', 'Male', '2003-05-25', '3, Sadguru Park, Kalawad Road, Rajkot - 360005', 'Manoj Sorathiya'],
                'prachi' => ['Prachi Jadeja', 'Female', '2003-01-18', 'Satellite Society, Jamkandorna Road, Dhoraji - 360410', 'Pradipsinh Jadeja'],
            ]],
        ];

        // Enrollment numbers continue the department's running sequence, like real admissions do.
        $sequence = 105;
        $n = 0;
        foreach ($batches as $semester => [$batchYear, $people]) {
            $i = 0;
            foreach ($people as $key => [$name, $gender, $dob, $address, $guardian]) {
                $n++;
                $enrollment = sprintf('CMS-%d-MCA-%05d', $batchYear, $sequence++);
                $user = User::firstOrCreate(['email' => "{$key}@cms.edu"], [
                    'name' => $name,
                    'password' => $this->passwordHash,
                    'role' => 'student',
                    'phone' => sprintf('+91 98765 5%04d', 1000 + $n),
                    'avatar' => $this->avatar("avatars/students/{$enrollment}.png", $name, $n),
                    'must_change_password' => false,
                ]);

                $this->students[$key] = Student::firstOrCreate(['enrollment_no' => $enrollment], [
                    'user_id' => $user->id,
                    'department_id' => $this->department->id,
                    'course_id' => $this->mca->id,
                    'batch_year' => $batchYear,
                    'current_semester' => $semester,
                    'gender' => $gender,
                    'dob' => $dob,
                    'address' => $address,
                    'guardian_name' => $guardian,
                    'guardian_phone' => sprintf('+91 98765 6%04d', 1000 + $n),
                    'status' => 'Active',
                    'section_id' => $sections[$semester][$i++ % 2]->id,
                ]);
            }
        }

        // Students from the base seed: put them in a section and give them a photo.
        $existing = Student::with('user')
            ->where('course_id', $this->mca->id)
            ->whereIn('current_semester', [1, 3])
            ->whereNotIn('id', collect($this->students)->pluck('id'))
            ->orderBy('id')
            ->get();
        foreach ($existing as $i => $student) {
            $this->fillBlank($student, ['section_id' => $sections[$student->current_semester][$i % 2]->id]);
            if ($student->user && ! $student->user->avatar) {
                $student->user->update(['avatar' => $this->avatar(
                    "avatars/students/{$student->enrollment_no}.png", $student->user->name, $student->id
                )]);
            }
        }

        Student::regenerateRollNumbers($this->mca->id, 1);
        Student::regenerateRollNumbers($this->mca->id, 3);
    }

    // ---------------------------------------------------------------------------------
    // Fees, attendance, marks and results
    // ---------------------------------------------------------------------------------

    private function fees(): void
    {
        // Course fee is Rs. 70,000 for 2026-27. key => [[amount, mode, date, remarks], ...]
        $payments = [
            'aarav' => [[35000, 'Online UPI', '2026-07-04', 'First installment of 2026-27 fee (Semester 3).'],
                [35000, 'Online UPI', '2026-11-02', 'Second installment. Annual fee fully paid.']],
            'krisha' => [[70000, 'Bank Cheque', '2026-07-06', 'Full annual fee 2026-27. Cheque no. 448210, State Bank of India.']],
            'parth' => [[40000, 'Cash', '2026-07-10', 'Part payment. Balance to be paid before semester exams.']],
            'riya' => [[35000, 'Online UPI', '2026-07-05', 'First installment of 2026-27 fee.'],
                [35000, 'Bank Cheque', '2026-10-28', 'Second installment. Cheque no. 113907, Bank of Baroda.']],
            'dev' => [[20000, 'Cash', '2026-07-15', 'Part payment. Scholarship form submitted for the balance.']],
            'nidhi' => [[70000, 'Online UPI', '2026-07-03', 'Full annual fee 2026-27.']],
            'harsh' => [[35000, 'Bank Cheque', '2026-07-12', 'First installment. Cheque no. 902144, HDFC Bank.']],
            'pooja' => [[50000, 'Online UPI', '2026-07-08', 'Part payment of 2026-27 fee.']],
            'yash' => [[70000, 'Online UPI', '2026-07-14', 'Admission fee and full annual fee 2026-27.']],
            'diya' => [[35000, 'Cash', '2026-07-16', 'First installment at admission.']],
            'meet' => [[70000, 'Bank Cheque', '2026-07-15', 'Full annual fee. Cheque no. 660431, Bank of India.']],
            'hetvi' => [[35000, 'Online UPI', '2026-07-17', 'First installment at admission.'],
                [20000, 'Online UPI', '2026-11-20', 'Part of second installment.']],
            'khushi' => [[70000, 'Online UPI', '2026-07-14', 'Admission fee and full annual fee 2026-27.']],
            'om' => [[35000, 'Cash', '2026-07-18', 'First installment at admission.']],
            'prachi' => [[70000, 'Bank Cheque', '2026-07-16', 'Full annual fee. Cheque no. 275519, Saurashtra Gramin Bank.']],
            // Jay Zala has not paid yet, so the dues ledger has an unpaid student to show.
        ];

        foreach ($payments as $key => $rows) {
            $student = $this->students[$key];
            if ($student->feePayments()->exists()) {
                continue;
            }
            foreach ($rows as [$amount, $mode, $date, $remarks]) {
                FeePayment::create([
                    'student_id' => $student->id,
                    'receipt_no' => $this->nextReceiptNo(substr($date, 0, 4)),
                    'amount_paid' => $amount,
                    'payment_mode' => $mode,
                    'payment_date' => $date,
                    'remarks' => $remarks,
                ]);
            }
        }
    }

    private function nextReceiptNo(string $year): string
    {
        // Same format and sequence as FeeController, so receipts made in the app continue from here.
        $last = FeePayment::where('receipt_no', 'like', "REC-{$year}-%")->orderByDesc('id')->value('receipt_no');

        return sprintf('REC-%s-%05d', $year, $last ? ((int) substr($last, -5)) + 1 : 1);
    }

    private function attendance(): void
    {
        // The last 12 teaching days (Monday to Saturday), oldest first.
        $days = [];
        for ($day = CarbonImmutable::today()->subDay(); count($days) < 12; $day = $day->subDay()) {
            if (! $day->isSunday()) {
                $days[] = $day->toDateString();
            }
        }
        $days = array_reverse($days);

        // Two students with poor attendance, so the low-attendance report has entries.
        $irregular = array_filter([$this->students['dev']->id ?? null, $this->students['jay']->id ?? null]);

        $students = $this->activeMcaStudents();
        $existing = Attendance::whereIn('student_id', $students->pluck('id'))
            ->get(['student_id', 'subject_id', 'date'])
            ->map(fn ($a) => "{$a->student_id}|{$a->subject_id}|" . substr((string) $a->getRawOriginal('date'), 0, 10))
            ->flip();

        $rows = [];
        $now = now();
        foreach ($students as $student) {
            foreach ($this->subjectsFor($student->current_semester) as $subject) {
                foreach ($days as $date) {
                    if (isset($existing["{$student->id}|{$subject->id}|{$date}"])) {
                        continue;
                    }
                    $roll = crc32("att|{$student->id}|{$subject->code}|{$date}") % 100;
                    [$presentBelow, $lateBelow] = in_array($student->id, $irregular, true) ? [58, 64] : [86, 91];
                    $rows[] = [
                        'student_id' => $student->id,
                        'subject_id' => $subject->id,
                        'date' => $date,
                        'status' => $roll < $presentBelow ? 'present' : ($roll < $lateBelow ? 'late' : 'absent'),
                        'marked_by' => $subject->teacher_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Attendance::insert($chunk);
        }
    }

    private function examMarks(): void
    {
        foreach ($this->activeMcaStudents() as $student) {
            // Semester 1 students have their Semester 1 results; Semester 3 students have 1, 2 and 3.
            $semesters = $student->current_semester == 1 ? [1] : [1, 2, 3];
            foreach ($semesters as $semester) {
                foreach ($this->subjectsFor($semester) as $subject) {
                    $hash = crc32("marks|{$student->enrollment_no}|{$subject->code}");
                    $internal = 18 + $hash % 23;          // 18 to 40
                    $external = 26 + ($hash >> 8) % 35;   // 26 to 60

                    // One failed subject, so the marksheet and CGPA show how an F is handled.
                    if (isset($this->students['dev']) && $student->id === $this->students['dev']->id && $subject->code === 'MCA205') {
                        [$internal, $external] = [15, 21];
                    }

                    $total = $internal + $external;
                    [$grade, $point] = ExamMark::gradeFor($total);
                    ExamMark::firstOrCreate(['student_id' => $student->id, 'subject_id' => $subject->id], [
                        'semester' => $semester,
                        'internal_marks' => $internal,
                        'external_marks' => $external,
                        'total_marks' => $total,
                        'grade' => $grade,
                        'grade_point' => $point,
                    ]);
                }
            }
        }
    }

    private function resultCollections(): void
    {
        // Printed results for completed semesters. Two students have not collected Semester 2 yet.
        $notCollected = array_filter([$this->students['harsh']->id ?? null, $this->students['pooja']->id ?? null]);

        foreach ($this->activeMcaStudents()->where('current_semester', 3) as $i => $student) {
            foreach ([1 => '2026-02-09', 2 => '2026-08-04'] as $semester => $releaseDay) {
                $collected = ! ($semester === 2 && in_array($student->id, $notCollected, true));
                ResultCollection::firstOrCreate(['student_id' => $student->id, 'semester' => $semester], [
                    'collected' => $collected,
                    'collected_at' => $collected
                        ? CarbonImmutable::parse($releaseDay)->addDays($i % 6)->setTime(10 + $i % 5, 15)
                        : null,
                    'collected_by' => $collected ? $this->admin->id : null,
                ]);
            }
        }
    }

    // ---------------------------------------------------------------------------------
    // Timetable
    // ---------------------------------------------------------------------------------

    private function timetable(): void
    {
        $slots = [
            ['09:30:00', '10:30:00'],
            ['10:30:00', '11:30:00'],
            ['12:00:00', '13:00:00'],
            ['13:00:00', '14:00:00'], // last period of the day is a lab
        ];

        // Built so no teacher is in two classes at once across Semester 1 and Semester 3.
        $grid = [
            1 => [
                'Monday' => ['MCA101', 'MCA102', 'MCA103', 'MCA104'],
                'Tuesday' => ['MCA105', 'MCA101', 'MCA102', 'MCA104'],
                'Wednesday' => ['MCA104', 'MCA103', 'MCA105', 'MCA101'],
                'Thursday' => ['MCA102', 'MCA105', 'MCA103', 'MCA101'],
                'Friday' => ['MCA103', 'MCA101', 'MCA104', 'MCA102'],
                'Saturday' => ['MCA105', 'MCA102'],
            ],
            3 => [
                'Monday' => ['MCA301', 'MCA304', 'MCA303', 'MCA305'],
                'Tuesday' => ['MCA303', 'MCA302', 'MCA304', 'MCA301'],
                'Wednesday' => ['MCA302', 'MCA305', 'MCA304', 'MCA303'],
                'Thursday' => ['MCA304', 'MCA301', 'MCA305', 'MCA302'],
                'Friday' => ['MCA305', 'MCA303', 'MCA301', 'MCA304'],
                'Saturday' => ['MCA302', 'MCA304'],
            ],
        ];
        $rooms = [1 => ['Room 101', 'Computer Lab 1'], 3 => ['Room 204', 'Lab 102']];

        foreach ($grid as $semester => $days) {
            foreach ($days as $day => $codes) {
                foreach ($codes as $period => $code) {
                    $subject = $this->subjects[$code];
                    $isLab = $period === 3;
                    Timetable::firstOrCreate([
                        'course_id' => $this->mca->id,
                        'semester' => $semester,
                        'day_of_week' => $day,
                        'start_time' => $slots[$period][0],
                        'specific_date' => null,
                    ], [
                        'end_time' => $slots[$period][1],
                        'type' => $isLab ? 'Lab' : 'Lecture',
                        'subject_id' => $subject->id,
                        'staff_id' => $subject->teacher_id,
                        'classroom' => $rooms[$semester][$isLab ? 1 : 0],
                    ]);
                }

                if ($day !== 'Saturday') {
                    Timetable::firstOrCreate([
                        'course_id' => $this->mca->id,
                        'semester' => $semester,
                        'day_of_week' => $day,
                        'start_time' => '11:30:00',
                        'specific_date' => null,
                    ], [
                        'end_time' => '12:00:00',
                        'type' => 'Break',
                        'label' => 'Recess',
                    ]);
                }
            }
        }

        // One-time extra sessions next Saturday, shown as date-specific changes.
        $saturday = CarbonImmutable::today()->next(CarbonImmutable::SATURDAY);
        foreach ([3 => ['MCA304', 'Seminar Hall'], 1 => ['MCA102', 'Computer Lab 1']] as $semester => [$code, $room]) {
            $exists = Timetable::where('course_id', $this->mca->id)
                ->where('semester', $semester)
                ->whereDate('specific_date', $saturday->toDateString())
                ->where('start_time', '12:00:00')
                ->exists();
            if ($exists) {
                continue;
            }
            Timetable::create([
                'course_id' => $this->mca->id,
                'semester' => $semester,
                'specific_date' => $saturday->toDateString(),
                'start_time' => '12:00:00',
                'day_of_week' => 'Saturday',
                'end_time' => '13:00:00',
                'type' => 'Lecture',
                'subject_id' => $this->subjects[$code]->id,
                'staff_id' => $this->subjects[$code]->teacher_id,
                'classroom' => $room,
            ]);
        }
    }

    // ---------------------------------------------------------------------------------
    // Study material, assignments and syllabi
    // ---------------------------------------------------------------------------------

    private function studyMaterial(): void
    {
        // code => [notes title, notes topics, assignment title, assignment task, due in days (negative = past)]
        $material = [
            'MCA101' => ['Unit 1 Notes: Classes, Objects and Inheritance',
                ['Classes, objects and constructors', 'Encapsulation and access modifiers', 'Inheritance and method overriding', 'Abstract classes and interfaces'],
                'Assignment 1: Library Management Classes in Java',
                'Design Book, Member and Loan classes with inheritance and interfaces. Submit source code and a class diagram.', -9],
            'MCA102' => ['Unit 1 Notes: Arrays, Stacks and Queues',
                ['Time and space complexity', 'Array operations', 'Stack using array and linked list', 'Circular queue and deque'],
                'Assignment 1: Expression Evaluation using Stack',
                'Convert infix expressions to postfix and evaluate them using a stack. Include ten test cases.', -6],
            'MCA103' => ['Unit 1 Notes: ER Model and Normalisation',
                ['Entity-relationship diagrams', 'Keys and constraints', '1NF, 2NF, 3NF and BCNF', 'Converting ER diagrams to tables'],
                'Assignment 1: ER Diagram for a Hospital System',
                'Draw the ER diagram, convert it to tables and normalise them to 3NF.', -3],
            'MCA104' => ['Unit 1 Notes: OSI and TCP/IP Models',
                ['Network topologies', 'OSI seven-layer model', 'TCP/IP protocol suite', 'IPv4 addressing and subnetting'],
                'Assignment 1: Subnetting Worksheet',
                'Solve the 15 subnetting problems and design an addressing plan for a college campus.', 5],
            'MCA105' => ['Unit 1 Notes: Sets, Relations and Functions',
                ['Set operations and Venn diagrams', 'Relations and their properties', 'Functions and composition', 'Mathematical induction'],
                'Assignment 1: Probability and Statistics Problems',
                'Solve the problem set on mean, variance, probability distributions and correlation.', 9],
            'MCA301' => ['Unit 2 Notes: REST APIs with Laravel Sanctum',
                ['API routes and resource controllers', 'Token authentication with Sanctum', 'API resources and validation', 'Rate limiting and versioning'],
                'Assignment 2: Student REST API with Token Login',
                'Build a REST API for student records with Sanctum tokens, validation and feature tests.', -8],
            'MCA302' => ['Unit 1 Notes: Transactions and Concurrency Control',
                ['ACID properties', 'Schedules and serialisability', 'Locking protocols', 'Deadlock detection and recovery'],
                'Assignment 1: Query Optimisation Case Study',
                'Analyse five slow queries with EXPLAIN, add suitable indexes and report the improvement.', -5],
            'MCA303' => ['Unit 1 Notes: Cloud Service Models and Docker',
                ['IaaS, PaaS and SaaS', 'Virtualisation and containers', 'Docker images and Dockerfiles', 'Continuous integration pipelines'],
                'Assignment 1: Containerise a PHP Application',
                'Write a Dockerfile and docker-compose file for a Laravel app with MySQL and run it locally.', -2],
            'MCA304' => ['Unit 1 Notes: Supervised Learning',
                ['Linear and logistic regression', 'Decision trees', 'Train/test split and cross-validation', 'Evaluation metrics'],
                'Assignment 1: Predicting Student Performance',
                'Train a regression model on the given dataset, compare two algorithms and explain the results.', 6],
            'MCA305' => ['Unit 1 Notes: Android Activities and Layouts',
                ['Android project structure', 'Activity lifecycle', 'ConstraintLayout and RecyclerView', 'Intents and navigation'],
                'Assignment 1: Attendance Viewer App',
                'Build an Android app that lists subjects and shows attendance percentage for each one.', 10],
        ];

        $today = CarbonImmutable::today();
        foreach ($material as $code => [$notesTitle, $topics, $taskTitle, $task, $dueIn]) {
            $subject = $this->subjects[$code];
            $teacher = User::find($subject->teacher_id);
            $slug = strtolower($code);

            StudyMaterial::firstOrCreate(['subject_id' => $subject->id, 'title' => $notesTitle], [
                'uploaded_by' => $subject->teacher_id,
                'description' => 'Lecture notes covering: ' . implode(', ', $topics) . '.',
                'type' => 'notes',
                'file_path' => $this->pdf("study_materials/mca/{$slug}-notes.pdf", $notesTitle,
                    "{$code} {$subject->name} · Semester {$subject->semester} · {$teacher->name}",
                    $this->listHtml($topics) . '<p>Read these notes before the next lecture and bring your questions.</p>'),
                'due_date' => null,
            ]);

            $assignment = StudyMaterial::firstOrCreate(['subject_id' => $subject->id, 'title' => $taskTitle], [
                'uploaded_by' => $subject->teacher_id,
                'description' => $task,
                'type' => 'assignment',
                'file_path' => $this->pdf("study_materials/mca/{$slug}-assignment.pdf", $taskTitle,
                    "{$code} {$subject->name} · Semester {$subject->semester} · {$teacher->name}",
                    "<p>{$task}</p><p><strong>Due date:</strong> {$today->addDays($dueIn)->format('d M Y')}</p>"
                    . '<p><strong>Marks:</strong> 100. Late submissions lose 10 marks per day.</p>'),
                'due_date' => $today->addDays($dueIn)->toDateString(),
            ]);

            $this->submissions($assignment, $subject, $dueIn < 0);
        }
    }

    private function submissions(StudyMaterial $assignment, Subject $subject, bool $deadlinePassed): void
    {
        $comments = [
            'Submitted the source code and a short report. All test cases pass.',
            'Report and screenshots attached. Please check the last section.',
            'Completed all parts. I used the approach discussed in class.',
            'Uploaded the final version after fixing the output format.',
        ];

        foreach ($this->activeMcaStudents()->where('current_semester', $subject->semester)->values() as $i => $student) {
            // Most students submit once the deadline has passed; a few have submitted early otherwise.
            $roll = crc32("sub|{$student->enrollment_no}|{$subject->code}") % 100;
            if ($roll >= ($deadlinePassed ? 85 : 40)) {
                continue;
            }

            AssignmentSubmission::firstOrCreate(['study_material_id' => $assignment->id, 'student_id' => $student->id], [
                'file_path' => $this->pdf(
                    "assignment_submissions/mca/{$student->enrollment_no}-" . strtolower($subject->code) . '.pdf',
                    $assignment->title,
                    "Submitted by {$student->user->name} ({$student->enrollment_no}) · {$subject->code} {$subject->name}",
                    "<p>{$assignment->description}</p><p>{$comments[$i % count($comments)]}</p>"
                ),
                'comments' => $comments[$i % count($comments)],
                'status' => $deadlinePassed ? 'graded' : 'submitted',
                'marks_obtained' => $deadlinePassed ? 55 + $roll % 44 : null,
            ]);
        }
    }

    private function syllabi(): void
    {
        foreach ([1, 2, 3, 4] as $semester) {
            $subjects = $this->subjectsFor($semester);
            $credits = $subjects->sum('credits');
            $rows = $subjects->map(fn ($s) => "<tr><td>{$s->code}</td><td>{$s->name}</td><td>{$s->credits}</td>"
                . '<td>' . e(optional(User::find($s->teacher_id))->name) . '</td></tr>')->implode('');

            CourseSyllabus::firstOrCreate(['course_id' => $this->mca->id, 'semester' => $semester], [
                'title' => "MCA Semester {$semester} Syllabus (2026-27)",
                'description' => "{$subjects->count()} subjects, {$credits} credits. Each subject has internal assessment (40 marks) "
                    . 'and a university examination (60 marks), as per the Saurashtra University scheme.',
                'syllabus_pdf_path' => $this->pdf("syllabi/mca-semester-{$semester}.pdf", "MCA Semester {$semester} Syllabus",
                    'Master of Computer Applications · Academic year 2026-27',
                    '<table><tr><th>Code</th><th>Subject</th><th>Credits</th><th>Faculty</th></tr>' . $rows . '</table>'
                    . "<p>Total credits: {$credits}. Internal assessment 40 marks + university examination 60 marks per subject.</p>"),
                'uploaded_by' => $this->admin->id,
            ]);
        }
    }

    // ---------------------------------------------------------------------------------
    // Notices, hostel, leave, complaints
    // ---------------------------------------------------------------------------------

    private function notices(): void
    {
        $notices = [
            ['MCA Semester 1: Internal Test Schedule', 'students', 'urgent', 1, $this->admin,
                'Internal tests for all MCA Semester 1 subjects will be held from 21 to 26 December in Room 101. '
                . 'Carry your college ID card. The subject-wise schedule is attached.'],
            ['MCA Semester 3: Industrial Visit to an IT Park', 'students', 'normal', 3, $this->staff['NJ'] ?? $this->admin,
                'An industrial visit to a software park in Rajkot is planned for Semester 3 students. '
                . 'Submit the signed consent form to your class teacher by Friday.'],
            ['MCA Semester 3: Project Synopsis Submission', 'students', 'normal', 3, $this->staff['SJ'] ?? $this->admin,
                'Submit your Semester 4 major project synopsis (2 to 3 pages) with your guide\'s signature. '
                . 'The format and evaluation rubric are attached.'],
            ['MCA Faculty: Question Papers for Semester 1 Internals', 'staff', 'urgent', 1, $this->admin,
                'All MCA faculty must submit two sets of internal test question papers with answer keys to the exam cell '
                . 'before 18 December.'],
        ];

        foreach ($notices as $i => [$title, $audience, $priority, $semester, $poster, $content]) {
            Notice::firstOrCreate(['title' => $title], [
                'content' => $content,
                'target_audience' => $audience,
                'priority' => $priority,
                'attachment_path' => $this->pdf('notices/mca-notice-' . ($i + 1) . '.pdf', $title,
                    'Harivandana College · Department of Computer Applications', "<p>{$content}</p>"),
                'posted_by' => $poster->id,
                'course_id' => $this->mca->id,
                'semester' => $semester,
            ]);
        }
    }

    private function hostel(): void
    {
        $rooms = [
            'A-101' => ['Boys Hostel - Block A', 3, 45000],
            'A-102' => ['Boys Hostel - Block A', 3, 45000],
            'A-103' => ['Boys Hostel - Block A', 2, 52000],
            'B-101' => ['Girls Hostel - Block B', 3, 45000],
            'B-102' => ['Girls Hostel - Block B', 2, 52000],
        ];
        $roomModels = [];
        foreach ($rooms as $roomNo => [$building, $capacity, $fee]) {
            $roomModels[$roomNo] = HostelRoom::firstOrCreate(['building_name' => $building, 'room_no' => $roomNo], [
                'capacity' => $capacity,
                'current_occupancy' => 0,
                'annual_fee' => $fee,
            ]);
        }

        // Students from outside Rajkot live in the hostel.
        $allotments = ['dev' => 'A-101', 'harsh' => 'A-101', 'meet' => 'A-102', 'jay' => 'A-102', 'diya' => 'B-101', 'prachi' => 'B-101'];
        foreach ($allotments as $key => $roomNo) {
            $student = $this->students[$key];
            RoomAllotment::firstOrCreate(['student_id' => $student->id], [
                'hostel_room_id' => $roomModels[$roomNo]->id,
                'allotment_date' => $student->batch_year == 2025 ? '2025-07-10' : '2026-07-08',
            ]);
        }
        foreach ($roomModels as $room) {
            $room->update(['current_occupancy' => $room->allotments()->count()]);
        }

        $today = CarbonImmutable::today();
        $outpasses = [
            ['dev', 'Going home to Gondal for the Diwali vacation', '2026-11-06 16:00', '2026-11-16 19:00'],
            ['diya', 'Medical check-up at Civil Hospital, Junagadh', '2026-11-28 09:00', '2026-11-28 20:00'],
            ['harsh', 'Cousin\'s wedding at Morbi', '2026-12-04 14:00', '2026-12-06 20:30'],
            ['prachi', 'Weekend home visit to Dhoraji', $today->next(CarbonImmutable::SATURDAY)->format('Y-m-d') . ' 13:00',
                $today->next(CarbonImmutable::SUNDAY)->format('Y-m-d') . ' 19:30'],
        ];
        foreach ($outpasses as [$key, $reason, $out, $in]) {
            Outpass::firstOrCreate(['student_id' => $this->students[$key]->id, 'reason' => $reason], [
                'out_time' => $out,
                'in_time' => $in,
                'status' => 'Approved',
            ]);
        }
    }

    private function staffLeave(): void
    {
        $today = CarbonImmutable::today();
        $leaves = [
            ['NJ', 'Casual Leave', '2026-10-12', '2026-10-13', 'Family function in Ahmedabad.', 'Approved'],
            ['HP', 'Sick Leave', '2026-11-23', '2026-11-25', 'Viral fever. Medical certificate submitted to the office.', 'Approved'],
            ['KV', 'Academic Leave', $today->addDays(10)->toDateString(), $today->addDays(14)->toDateString(),
                'Attending a five-day Faculty Development Programme on Cloud Computing at Gujarat Technological University.', 'Pending'],
            ['DT', 'Casual Leave', '2026-12-02', '2026-12-02', 'Personal work at the bank.', 'Rejected'],
            ['SJ', 'Academic Leave', $today->addDays(20)->toDateString(), $today->addDays(21)->toDateString(),
                'Presenting a research paper at a national conference on Web Technologies.', 'Pending'],
        ];

        foreach ($leaves as [$code, $type, $start, $end, $reason, $status]) {
            if (! isset($this->staff[$code])) {
                continue;
            }
            LeaveRequest::firstOrCreate(['user_id' => $this->staff[$code]->id, 'reason' => $reason], [
                'leave_type' => $type,
                'start_date' => $start,
                'end_date' => $end,
                'status' => $status,
            ]);
        }
    }

    private function complaints(): void
    {
        $complaints = [
            ['krisha', 'IT & Infrastructure', 'Wi-Fi not working in Lab 102',
                'The Wi-Fi in Lab 102 has been disconnecting every few minutes since Monday, so we cannot install packages during the DevOps practical.', 'In Progress'],
            ['dev', 'Hostel', 'Water cooler not working on Block A first floor',
                'The water cooler near room A-101 has not been cooling water for a week. Please get it repaired.', 'Resolved'],
            ['diya', 'Mess', 'Quality of mess food on weekends',
                'On Saturdays and Sundays the dinner is often cold and the menu is not followed. Please look into it.', 'Open'],
            ['yash', 'Academic', 'JDK 21 missing on Computer Lab 1 systems',
                'Systems 5 to 12 in Computer Lab 1 still have JDK 8, but the Java practicals need JDK 21.', 'Resolved'],
            ['pooja', 'Academic', 'Request for an extra Machine Learning doubt session',
                'Many of us found the regression unit difficult. We request one extra doubt-solving session before the internal test.', 'Open'],
        ];

        foreach ($complaints as [$key, $category, $title, $description, $status]) {
            Complaint::firstOrCreate(['user_id' => $this->students[$key]->user_id, 'title' => $title], [
                'category' => $category,
                'description' => $description,
                'status' => $status,
            ]);
        }
    }

    // ---------------------------------------------------------------------------------
    // Admission applications
    // ---------------------------------------------------------------------------------

    private function admissionApplications(): void
    {
        // [first, last (father's first name), surname, gender, category, father, mother, address,
        //  wants hostel, hostel preference, status, linked student key, rejection reason]
        $applications = [
            ['Aditi', 'Rakeshbhai', 'Shah', 'Female', 'OBC', 'Rakesh Shah', 'Meena Shah',
                '27, Ramnagar Society, Gondal Road, Rajkot - 360002', false, null, 'Pending', null, null],
            ['Bhavesh', 'Kishorbhai', 'Patel', 'Male', 'General', 'Kishor Patel', 'Geeta Patel',
                'Near Gayatri Temple, Bhadar Road, Upleta - 360490', true, 'Boys Hostel - 3 sharing', 'Pending', null, null],
            ['Mitali', 'Hareshbhai', 'Joshi', 'Female', 'SC', 'Haresh Joshi', 'Kokila Joshi',
                '11, Shraddha Park, Jamnagar Road, Rajkot - 360006', false, null, 'Pending', null, null],
            ['Nikunj', 'Ashokbhai', 'Vadher', 'Male', 'ST', 'Ashok Vadher', 'Savita Vadher',
                'Kadiya Plot, Chhaya Road, Porbandar - 360575', true, 'Boys Hostel - 2 sharing', 'Pending', null, null],
            ['Yash', 'Pankajbhai', 'Bhatt', 'Male', 'General', 'Pankaj Bhatt', 'Rekha Bhatt',
                '17, Jalaram Plot, Jamnagar Road, Rajkot - 360006', false, null, 'Approved', 'yash', null],
            ['Khushi', 'Niravbhai', 'Vyas', 'Female', 'OBC', 'Nirav Vyas', 'Hema Vyas',
                '56, Laxminagar Main Road, Rajkot - 360004', false, null, 'Approved', 'khushi', null],
            ['Sagar', 'Mukeshbhai', 'Chavda', 'Male', 'General', 'Mukesh Chavda', 'Jyoti Chavda',
                'Bhagvatipara, Dhebar Road, Rajkot - 360001', false, null, 'Rejected', null,
                'Graduation marks (44%) are below the 50% eligibility requirement for MCA.'],
        ];

        foreach ($applications as $i => [$first, $last, $surname, $gender, $category, $father, $mother, $address,
                     $wantsHostel, $hostelPreference, $status, $studentKey, $rejectionReason]) {
            $student = $studentKey ? $this->students[$studentKey] : null;
            $slug = strtolower("{$first}-{$surname}");
            $aadhaar = sprintf('1111 2222 %04d', 3401 + $i);
            $reviewed = $status === 'Pending' ? null : CarbonImmutable::parse('2026-07-05 11:00')->addDays($i - 4);

            AdmissionApplication::firstOrCreate(['aadhar_number' => $aadhaar], [
                'surname' => $surname,
                'first_name' => $first,
                'last_name' => $last,
                'father_name' => $father,
                'mother_name' => $mother,
                'gender' => $gender,
                'photo_path' => $this->image("admission_applications/photos/{$slug}.png", "{$first} {$surname}", $i + 3),
                'aadhar_photo_path' => $this->documentCard("admission_applications/aadhar/{$slug}.png",
                    'Aadhaar card copy', "{$first} {$last} {$surname}", "No. {$aadhaar}"),
                'category' => $category,
                'caste_certificate_path' => $category === 'General' ? null
                    : $this->pdf("admission_applications/caste_certificates/{$slug}.pdf", "{$category} Caste Certificate (copy)",
                        "{$first} {$last} {$surname}", "<p>Demo placeholder for the {$category} caste certificate uploaded with the application.</p>"),
                'mobile' => $student?->user->phone ?? sprintf('+91 98765 8%04d', 1001 + $i),
                'father_mobile' => sprintf('+91 98765 8%04d', 2001 + $i),
                'mother_mobile' => sprintf('+91 98765 8%04d', 3001 + $i),
                'email' => $student?->user->email ?? strtolower("{$first}.{$surname}") . '@example.com',
                'home_address' => $address,
                'permanent_address' => $address,
                'wants_hostel' => $wantsHostel,
                'hostel_preference' => $hostelPreference,
                'course_id' => $this->mca->id,
                'status' => $status,
                'reviewed_by' => $reviewed ? $this->admin->id : null,
                'reviewed_at' => $reviewed,
                'rejection_reason' => $rejectionReason,
                'student_id' => $student?->id,
            ]);
        }
    }

    /** Fill the blank fields on the MCA records that DatabaseSeeder creates. */
    private function completeBaseSeedRecords(): void
    {
        $mcaSubjectIds = collect($this->subjects)->pluck('id');

        foreach (StudyMaterial::whereIn('subject_id', $mcaSubjectIds)->whereNull('file_path')->with('subject')->get() as $material) {
            $material->update(['file_path' => $this->pdf("study_materials/mca/material-{$material->id}.pdf", $material->title,
                "{$material->subject->code} {$material->subject->name} · Semester {$material->subject->semester}",
                '<p>' . e($material->description) . '</p>')]);
        }

        $submissions = AssignmentSubmission::whereNull('file_path')
            ->whereHas('studyMaterial', fn ($q) => $q->whereIn('subject_id', $mcaSubjectIds))
            ->with(['studyMaterial', 'student.user'])
            ->get();
        foreach ($submissions as $submission) {
            $submission->update(['file_path' => $this->pdf(
                "assignment_submissions/mca/submission-{$submission->id}.pdf", $submission->studyMaterial->title,
                "Submitted by {$submission->student->user->name} ({$submission->student->enrollment_no})",
                '<p>' . e($submission->comments ?: $submission->studyMaterial->description) . '</p>'
            )]);
        }

        $applications = AdmissionApplication::where('course_id', $this->mca->id)
            ->where(fn ($q) => $q->whereNull('photo_path')->orWhereNull('father_mobile'))
            ->get();
        foreach ($applications as $i => $application) {
            $slug = 'application-' . $application->id;
            $this->fillBlank($application, [
                'photo_path' => $this->image("admission_applications/photos/{$slug}.png",
                    "{$application->first_name} {$application->surname}", $application->id),
                'aadhar_photo_path' => $this->documentCard("admission_applications/aadhar/{$slug}.png", 'Aadhaar card copy',
                    $application->fullName(), "No. {$application->aadhar_number}"),
                'father_mobile' => sprintf('+91 98765 8%04d', 4001 + $i),
                'mother_mobile' => sprintf('+91 98765 8%04d', 5001 + $i),
            ]);
            if ($application->status !== 'Pending') {
                $this->fillBlank($application, ['reviewed_by' => $this->admin->id, 'reviewed_at' => '2026-07-02 12:30:00']);
            }
        }
    }

    private function collegeIdentity(): void
    {
        // Replace the installer's placeholder college name; never overwrite one set in Settings.
        $settings = SiteSetting::first();
        if (! $settings) {
            return;
        }
        if (in_array($settings->site_name, ['', 'CMS College of Technology', 'College Management System'], true)) {
            $settings->site_name = 'Harivandana College';
        }
        $this->fillBlank($settings, ['affiliation' => 'Affiliated to Saurashtra University, Rajkot']);
        $settings->save();
    }

    // ---------------------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------------------

    private function activeMcaStudents()
    {
        return Student::with('user')
            ->where('course_id', $this->mca->id)
            ->where('status', 'Active')
            ->whereIn('current_semester', [1, 3])
            ->orderBy('id')
            ->get();
    }

    private function subjectsFor(int $semester)
    {
        return collect($this->subjects)->filter(fn (Subject $s) => (int) $s->semester === $semester)->values();
    }

    /** Set only the attributes that are still empty, then save. */
    private function fillBlank(Model $model, array $values): void
    {
        foreach ($values as $key => $value) {
            if ($model->{$key} === null || $model->{$key} === '') {
                $model->{$key} = $value;
            }
        }
        if ($model->isDirty()) {
            $model->save();
        }
    }

    /** Generate an initials avatar and return its public URL path, e.g. /storage/avatars/... */
    private function avatar(string $path, string $name, int $colour): string
    {
        return '/storage/' . $this->image($path, $name, $colour);
    }

    /** Generate a square initials image on the public disk and return its disk path. */
    private function image(string $path, string $name, int $colour): string
    {
        $disk = Storage::disk('public');
        if ($disk->exists($path)) {
            return $path;
        }

        $words = preg_split('/\s+/', trim(preg_replace('/^(Dr|Prof)\.\s+/', '', $name)));
        $initials = strtoupper(substr($words[0], 0, 1) . substr(end($words), 0, 1));

        $size = 256;
        $img = imagecreatetruecolor($size, $size);
        $bg = imagecolorallocate($img, ...self::COLOURS[$colour % count(self::COLOURS)]);
        imagefilledrectangle($img, 0, 0, $size, $size, $bg);
        $white = imagecolorallocate($img, 255, 255, 255);
        $font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $box = imagettfbbox(92, 0, $font, $initials);
        $x = (int) (($size - ($box[2] - $box[0])) / 2 - $box[0]);
        $y = (int) (($size - ($box[1] - $box[7])) / 2 - $box[7]);
        imagettftext($img, 92, 0, $x, $y, $white, $font, $initials);

        ob_start();
        imagepng($img);
        $disk->put($path, ob_get_clean());
        imagedestroy($img);

        return $path;
    }

    /** Generate a plain document image (used for scanned-ID uploads), clearly marked as demo data. */
    private function documentCard(string $path, string $title, string $name, string $detail): string
    {
        $disk = Storage::disk('public');
        if ($disk->exists($path)) {
            return $path;
        }

        $img = imagecreatetruecolor(640, 400);
        imagefilledrectangle($img, 0, 0, 640, 400, imagecolorallocate($img, 247, 243, 252));
        imagefilledrectangle($img, 0, 0, 640, 70, imagecolorallocate($img, 78, 42, 132));
        imagerectangle($img, 0, 0, 639, 399, imagecolorallocate($img, 213, 197, 233));
        $font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');
        $bold = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $white = imagecolorallocate($img, 255, 255, 255);
        $ink = imagecolorallocate($img, 48, 32, 64);
        $muted = imagecolorallocate($img, 118, 108, 130);
        imagettftext($img, 22, 0, 28, 46, $white, $bold, $title);
        imagettftext($img, 24, 0, 28, 160, $ink, $bold, $name);
        imagettftext($img, 18, 0, 28, 210, $ink, $font, $detail);
        imagettftext($img, 14, 0, 28, 360, $muted, $font, 'DEMO DOCUMENT - sample data, not a real ID');

        ob_start();
        imagepng($img);
        $disk->put($path, ob_get_clean());
        imagedestroy($img);

        return $path;
    }

    /** Render a simple branded PDF on the public disk and return its disk path. */
    private function pdf(string $path, string $title, string $subtitle, string $bodyHtml): string
    {
        $disk = Storage::disk('public');
        if ($disk->exists($path)) {
            return $path;
        }

        $html = '<html><head><meta charset="utf-8"><style>'
            . 'body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#302040;margin:0}'
            . '.band{background:#4e2a84;color:#fff;padding:18px 28px}.band h1{font-size:19px;margin:0 0 4px}'
            . '.band p{margin:0;font-size:11px;color:#e0d2e9}.body{padding:20px 28px;line-height:1.6}'
            . 'table{width:100%;border-collapse:collapse;margin:10px 0}th,td{border:1px solid #d5c5e9;padding:6px 8px;text-align:left}'
            . 'th{background:#eee7f7}.foot{position:fixed;bottom:16px;left:28px;font-size:9px;color:#766c82}'
            . '</style></head><body>'
            . '<div class="band"><h1>' . e($title) . '</h1><p>' . e($subtitle) . '</p></div>'
            . '<div class="body">' . $bodyHtml . '</div>'
            . '<div class="foot">Harivandana College · Department of Computer Applications · Demo document</div>'
            . '</body></html>';

        $disk->put($path, Pdf::loadHTML($html)->setPaper('a4')->output());

        return $path;
    }

    private function listHtml(array $items): string
    {
        return '<ol>' . implode('', array_map(fn ($item) => '<li>' . e($item) . '</li>', $items)) . '</ol>';
    }
}
