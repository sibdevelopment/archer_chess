<?php

namespace App\Http\Controllers\Admin;

use View;
use DataTables;
use App\Models\Role;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index()
    {
        return view('Admin.Employees.index');
    }

    public function data(Request $request)
    {
        $query = Employee::with('user')->select('employees.*');

        if ($request->status) {
            $query->wherehas('user', function ($q) use ($request) {
                $q->where('status', $request->status);
            });
        }
        return DataTables::eloquent($query)
            ->editColumn('first_name', function ($employee) {
                return $employee->user->first_name;
            })
            ->editColumn('last_name', function ($employee) {
                return $employee->user->last_name;
            })
            ->editColumn('email', function ($employee) {
                return '<img src="/backend/dist/images/svgs/icon-mail.svg" width="20" height="20" class="" alt="" /> &nbsp; ' . $employee->user->email;
            })
            ->editColumn('mobile', function ($employee) {
                return '<img src="/backend/dist/images/svgs/icon-phone.svg" width="20" height="20" class="" alt="" /> &nbsp; ' . $employee->user->mobile;
            })
            ->filterColumn('first_name', function ($query, $keyword) {
                $query->whereHas('user', function ($q) use ($keyword) {
                    $q->whereRaw("LOWER(users.first_name) like ?", ["%{$keyword}%"]);
                });
            })
            ->filterColumn('last_name', function ($query, $keyword) {
                $query->whereHas('user', function ($q) use ($keyword) {
                    $q->whereRaw("LOWER(users.last_name) like ?", ["%{$keyword}%"]);
                });
            })
            ->filterColumn('email', function ($query, $keyword) {
                $query->whereHas('user', function ($q) use ($keyword) {
                    $q->whereRaw("LOWER(users.email) like ?", ["%{$keyword}%"]);
                });
            })
            ->filterColumn('mobile', function ($query, $keyword) {
                $query->whereHas('user', function ($q) use ($keyword) {
                    $q->whereRaw("LOWER(users.mobile) like ?", ["%{$keyword}%"]);
                });
            })
            ->editColumn('status', function ($employee) {
                if ($employee->user->status == 'ACTIVE') {
                    return '<div class="form-check form-switch"><input class="form-check-input employee-status-switch" type="checkbox" checked data-routekey="' . $employee->route_key . '"/></div>';
                } else {
                    return '<div class="form-check form-switch"><input class="form-check-input employee-status-switch" type="checkbox" data-routekey="' . $employee->route_key . '"/></div>';
                }
            })
            ->addColumn('camera', function ($employee) {
                // show only if snapshot path exists
                if (!empty($employee->camera_snapshot_path)) {
                    $url = Storage::url($employee->camera_snapshot_path);
                    return '<img src="'. $url .'" alt="snap" style="width:48px;height:48px;object-fit:cover;border-radius:4px;border:1px solid #eee;" />';
                }

                // placeholder icon or dash
                return '<span class="text-muted" title="no snapshot">—</span>';
            })

            ->addColumn('action', function ($employee) {
                $edit  = '<a href="' . route('admin.employees.edit', ['employee' => $employee->route_key]) . '" class="badge bg-warning fs-1"><i class="fa fa-edit"></i></a>';
                $show = '<a href="' . route('admin.employees.show', ['employee' => $employee->route_key]) . '" class="badge bg-info fs-1 modal-one-btn" data-entity="employees" data-title="Employee" data-route-key="' . $employee->route_key . '"><i class="fa fa-eye"></i></a>';
                return $edit . ' ' . $show;
            })
            ->addIndexColumn()
            ->rawColumns(['full_name', 'first_name', 'camera','last_name', 'email', 'mobile', 'status', 'action'])->setRowId('id')->make(true);
    }

    public function list()
    {
        $employees = Employee::all();
        return response()->json([
            'status' => 'success',
            'list' => $employees
        ], 200);
    }

    public function create()
    {
        $roles = $this->assignableRoles();
        return view('Admin.Employees.form', compact('roles'));
    }

    public function store(Request $request)
    {
        $googleOnly = config('services.google.enabled');
        if ($googleOnly) {
            $this->rules['password'] = $this->rules['password_confirmation'] = 'prohibited';
        }
        $this->rules['roles.*'] = $this->activeRoleRule();
        $request->validate($this->rules, $this->customMessages);

        $user = new User;
        $user->fill($request->all());
        $user->password = bcrypt($googleOnly ? \Illuminate\Support\Str::random(48) : $request->password);
        
        $user->student_fees_edit = $request->has('student_fees_edit') ? 'YES' : 'NO';
        $user->batch_edit = $request->batch_edit ?? 'NO'; 
        $user->component_tab = $request->has('component_tab') ? 'YES' : 'NO';

        $user->save();

        $permissions = [];
        $user->assignRole($request->roles);
        foreach ($request->roles as $role_name) {
            $role = Role::where('name', $role_name)->first();
            array_push($permissions, $role->permissions()->get());
        }
        $user->syncPermissions($permissions);

        $employee = new Employee;
        $employee->fill($request->all());
        $employee->user_id = $user->id;
        $employee->decrypt_password = $request->password;
        $employee->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Employee Updated Successfully',
            'employee' => $employee
        ], 201);
    }

    public function show(Employee $employee)
    {
        return view('Admin.Employees.show', compact('employee'));
    }

    public function edit(Employee $employee)
    {
        $roles = $this->assignableRoles($employee->user);
        $decrypt_password = $employee->decrypt_password;
        return View('Admin.Employees.form', compact('employee', 'roles', 'decrypt_password'));
    }

    public function update(Request $request, $employee)
    {
        abort_if($employee->user->hasRole('SuperAdmin'), 403);
        $this->rules['email'] = 'required|email|unique:users,email,' . $employee->user->id;
        $this->rules['mobile'] = 'required|digits:10|unique:users,mobile,' . $employee->user->id;
        $this->rules['password'] = 'nullable|min:6';
        $this->rules['password_confirmation'] = 'nullable|same:password';
        if (config('services.google.enabled')) {
            $this->rules['password'] = $this->rules['password_confirmation'] = 'prohibited';
        }
        $this->rules['roles.*'] = $this->activeRoleRule();

        $request->validate($this->rules, $this->customMessages);

        $user = User::find($employee->user->id);
        $user->fill($request->except('password'));
        if ($request->filled('password')) {
            $user->password = bcrypt($request->password);
        }

        $user->student_fees_edit = $request->has('student_fees_edit') ? 'YES' : 'NO';
        $user->batch_edit = $request->batch_edit ?? 'NO';
        $user->component_tab = $request->has('component_tab') ? 'YES' : 'NO';

        $user->save();

        $permissions = [];
        $user->syncRoles([]);
        $user->assignRole($request->roles);
        foreach ($request->roles as $role_name) {
            $role = Role::where('name', $role_name)->first();
            array_push($permissions, $role->permissions()->get());
        }
        $user->syncPermissions($permissions);

        $employee->fill($request->all());
        if (config('services.google.enabled')) {
            $employee->decrypt_password = null;
        } elseif ($request->password) {
            $employee->decrypt_password = $request->password;
        }
        $employee->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Employee Updated Successfully',
            'employee' => $employee
        ], 201);
    }

    public function destroy(Employee $employee) {}

    private function assignableRoles(?User $user = null)
    {
        $systemRoles = getSystemRoles();
        $assignedRoleNames = $user ? $user->roles()->pluck('name')->toArray() : [];

        return Role::whereNotIn('name', $systemRoles)
            ->where(function ($query) use ($assignedRoleNames) {
                $query->where('status', 'ACTIVE');

                if (! empty($assignedRoleNames)) {
                    $query->orWhereIn('name', $assignedRoleNames);
                }
            })
            ->orderBy('name')
            ->get();
    }

    private function activeRoleRule(): array
    {
        return [
            'required',
            Rule::exists('roles', 'name')->where('status', 'ACTIVE')->whereNotIn('name', ['SuperAdmin', 'Student']),
        ];
    }

    public function changeStatus(Request $request)
    {
        $employee = Employee::findByKey($request->route_key);
        $user = User::find($employee->user_id);
        abort_if($user->hasRole('SuperAdmin'), 403);
        $user->status = $request->status;
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => $user->first_name . ' has marked ' . $user->status . ' successfully',
            'employee' => $employee
        ], 201);
    }

    private $rules = [
        'first_name' => 'required|regex:/^[\pL\s\-]+$/u',
        'last_name' => 'required|regex:/^[\pL\s\-]+$/u',
        'email' => 'required|email|unique:users,email',
        'mobile' => 'required|digits:10|unique:users,mobile',
        'password' => 'required|min:6',
        'password_confirmation' => 'required|same:password',
        'roles' => 'required|min:1',
        'status' => 'required',
    ];

    private $customMessages = [
        'first_name.required' => 'First Name is required',
        'first_name.regex' => 'First Name should contain only alphabets',
        'last_name.required' => 'Last Name is required',
        'last_name.regex' => 'Last Name should contain only alphabets',
        'email.required' => 'Email is required',
        'email.email' => 'Email should be a valid email',
        'email.unique' => 'Email already exists',
        'mobile.required' => 'Mobile is required',
        'mobile.digits' => 'Mobile should be 10 digits',
        'mobile.unique' => 'Mobile already exists',
        'password.required' => 'Password is required',
        'password.min' => 'Password should be minimum 6 characters',
        'confirm_password.required' => 'Confirm Password is required',
        'confirm_password.same' => 'Confirm Password should be same as Password',
        'roles.required' => 'Roles is required',
        'roles.*.exists' => 'Please select active roles only',
        'status.required' => 'Status is required',
    ];
}
