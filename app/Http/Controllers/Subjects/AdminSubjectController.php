<?php

namespace App\Http\Controllers\Subjects;

use App\Http\Controllers\Controller;
use App\Services\Subjects\SubjectLists;
use App\Support\SearchTerm;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSubjectController extends Controller
{
    public function index(Request $request, SubjectLists $lists): View
    {
        $search = SearchTerm::from($request);

        return view('subjects.admin-subjects', [
            'subjects' => $lists->forAdministrator($search),
            'search' => $search,
            // The header counts every subject, also while a search narrows the list.
            'totalSubjects' => $lists->countAll(),
        ]);
    }
}
