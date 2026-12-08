<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\StandardController;
use App\Http\Controllers\Api\SelfEvaluationController;
use App\Http\Controllers\Api\AmiController;
use App\Http\Controllers\Api\RtmController;
use App\Http\Controllers\Api\QualityImprovementController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AppearanceController;

Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/appearance', [AppearanceController::class, 'show']);
        Route::put('/appearance', [AppearanceController::class, 'update'])->middleware('permission:users.manage');
        Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view');

        Route::middleware('permission:users.view')->get('/users', [UserController::class, 'index']);
        Route::middleware('permission:users.manage')->group(function () {
            Route::post('/users', [UserController::class, 'store']);
            Route::put('/users/{user}', [UserController::class, 'update']);
        });

        Route::middleware('permission:master-data.view')->group(function () {
            Route::get('/institutions', [OrganizationController::class, 'institutions']);
            Route::get('/faculties', [OrganizationController::class, 'faculties']);
            Route::get('/study-programs', [OrganizationController::class, 'studyPrograms']);
            Route::get('/units', [OrganizationController::class, 'units']);
        });

        Route::middleware('permission:master-data.manage')->group(function () {
            Route::post('/faculties', [OrganizationController::class, 'storeFaculty']);
            Route::put('/faculties/{faculty}', [OrganizationController::class, 'updateFaculty']);
            Route::delete('/faculties/{faculty}', [OrganizationController::class, 'destroyFaculty']);
            Route::post('/study-programs', [OrganizationController::class, 'storeStudyProgram']);
            Route::put('/study-programs/{studyProgram}', [OrganizationController::class, 'updateStudyProgram']);
            Route::delete('/study-programs/{studyProgram}', [OrganizationController::class, 'destroyStudyProgram']);
            Route::post('/units', [OrganizationController::class, 'storeUnit']);
            Route::put('/units/{unit}', [OrganizationController::class, 'updateUnit']);
            Route::delete('/units/{unit}', [OrganizationController::class, 'destroyUnit']);
        });

        Route::middleware('permission:standards.view')->group(function () {
            Route::get('/standards', [StandardController::class, 'index']);
            Route::get('/standards/import-template', [StandardController::class, 'importTemplate']);
            Route::get('/standards/{standard}/indicators/import-template', [StandardController::class, 'indicatorImportTemplate']);
            Route::get('/standards/{standard}', [StandardController::class, 'show']);
        });

        Route::middleware('permission:standards.manage')->group(function () {
            Route::post('/standards', [StandardController::class, 'store']);
            Route::post('/standards/import', [StandardController::class, 'import']);
            Route::put('/standards/{standard}', [StandardController::class, 'update']);
            Route::post('/standards/{standard}/revisions', [StandardController::class, 'createRevision']);
            Route::post('/standards/{standard}/versions/{version}/activate', [StandardController::class, 'activateVersion']);
            Route::delete('/standards/{standard}', [StandardController::class, 'destroy']);
            Route::post('/standards/{standard}/indicators', [StandardController::class, 'storeIndicator']);
            Route::post('/standards/{standard}/indicators/import', [StandardController::class, 'importIndicators']);
            Route::put('/standards/{standard}/indicators/{indicator}', [StandardController::class, 'updateIndicator']);
            Route::delete('/standards/{standard}/indicators/{indicator}', [StandardController::class, 'destroyIndicator']);
            Route::post('/standards/{standard}/indicators/{indicator}/mappings', [StandardController::class, 'storeMapping']);
            Route::put('/standards/{standard}/indicators/{indicator}/mappings/{mapping}', [StandardController::class, 'updateMapping']);
            Route::delete('/standards/{standard}/indicators/{indicator}/mappings/{mapping}', [StandardController::class, 'destroyMapping']);
        });

        Route::middleware('permission:self-evaluation.view')->group(function () {
            Route::get('/self-evaluations/options', [SelfEvaluationController::class, 'options']);
            Route::get('/self-evaluations', [SelfEvaluationController::class, 'index']);
            Route::get('/self-evaluations/{selfEvaluation}', [SelfEvaluationController::class, 'show']);
            Route::get('/self-evaluations/{selfEvaluation}/evidences/{evidence}/download', [SelfEvaluationController::class, 'downloadEvidence']);
        });

        Route::middleware('permission:self-evaluation.manage')->group(function () {
            Route::post('/self-evaluations', [SelfEvaluationController::class, 'store']);
            Route::put('/self-evaluations/{selfEvaluation}', [SelfEvaluationController::class, 'update']);
            Route::delete('/self-evaluations/{selfEvaluation}', [SelfEvaluationController::class, 'destroy']);
            Route::post('/self-evaluations/{selfEvaluation}/results', [SelfEvaluationController::class, 'saveResult']);
            Route::delete('/self-evaluations/{selfEvaluation}/results/{result}', [SelfEvaluationController::class, 'destroyResult']);
            Route::post('/self-evaluations/{selfEvaluation}/results/{result}/evidences', [SelfEvaluationController::class, 'uploadEvidence']);
            Route::delete('/self-evaluations/{selfEvaluation}/evidences/{evidence}', [SelfEvaluationController::class, 'destroyEvidence']);
            Route::post('/self-evaluations/{selfEvaluation}/submit', [SelfEvaluationController::class, 'submit']);
        });

        Route::middleware('permission:audit.view')->group(function () {
            Route::get('/ami/options', [AmiController::class, 'options']);
            Route::get('/ami/findings', [AmiController::class, 'findings']);
            Route::get('/ami/cycles', [AmiController::class, 'index']);
            Route::get('/ami/cycles/{amiCycle}', [AmiController::class, 'showCycle']);
            Route::get('/ami/cycles/{amiCycle}/report', [AmiController::class, 'report']);
            Route::get('/ami/assignments/{amiAssignment}', [AmiController::class, 'showAssignment']);
            Route::get('/ami/evidences/{amiEvidence}/download', [AmiController::class, 'downloadEvidence']);
            Route::get('/ami/self-evaluation-evidences/{evidence}/download', [AmiController::class, 'downloadSelfEvaluationEvidenceForAudit']);
        });

        Route::middleware('permission:audit.manage')->group(function () {
            Route::post('/ami/cycles', [AmiController::class, 'storeCycle']);
            Route::patch('/ami/cycles/{amiCycle}/status', [AmiController::class, 'updateCycleStatus']);
            Route::post('/ami/cycles/{amiCycle}/assignments', [AmiController::class, 'storeAssignment']);
        });

        Route::middleware('permission:audit.perform')->group(function () {
            Route::put('/ami/assignments/{amiAssignment}/checklist/{item}', [AmiController::class, 'assessChecklist']);
            Route::post('/ami/assignments/{amiAssignment}/checklist/{item}/evidences', [AmiController::class, 'uploadChecklistEvidence']);
            Route::post('/ami/assignments/{amiAssignment}/findings', [AmiController::class, 'storeFinding']);
            Route::post('/ami/assignments/{amiAssignment}/submit', [AmiController::class, 'submitAssignment']);
        });

        Route::middleware('permission:audit.followup')->group(function () {
            Route::post('/ami/findings/{amiFinding}/evidences', [AmiController::class, 'uploadFindingEvidence']);
            Route::delete('/ami/findings/{amiFinding}/evidences/{amiEvidence}', [AmiController::class, 'destroyFindingEvidence']);
            Route::put('/ami/findings/{amiFinding}/action', [AmiController::class, 'updateFindingAction']);
        });

        Route::middleware('permission:audit.review')->group(function () {
            Route::post('/ami/assignments/{amiAssignment}/review', [AmiController::class, 'reviewAssignment']);
            Route::post('/ami/findings/{amiFinding}/verify', [AmiController::class, 'verifyFinding']);
        });

        Route::middleware('permission:quality-improvement.view')->group(function () {
            Route::get('/quality-improvements/options', [QualityImprovementController::class, 'options']);
            Route::get('/quality-improvements', [QualityImprovementController::class, 'index']);
            Route::get('/quality-improvements/report', [QualityImprovementController::class, 'report']);
            Route::get('/quality-improvements/report/export', [QualityImprovementController::class, 'exportReport']);
            Route::get('/quality-improvements/{program}', [QualityImprovementController::class, 'show']);
            Route::get('/quality-improvements/{program}/evidences/{evidence}/download', [QualityImprovementController::class, 'downloadEvidence']);
        });

        Route::middleware('permission:quality-improvement.manage')->group(function () {
            Route::post('/quality-improvements', [QualityImprovementController::class, 'store']);
            Route::put('/quality-improvements/{program}', [QualityImprovementController::class, 'update']);
            Route::patch('/quality-improvements/{program}/status', [QualityImprovementController::class, 'changeStatus']);
            Route::post('/quality-improvements/{program}/progress', [QualityImprovementController::class, 'addProgress']);
            Route::post('/quality-improvements/{program}/evidences', [QualityImprovementController::class, 'uploadEvidence']);
            Route::delete('/quality-improvements/{program}/evidences/{evidence}', [QualityImprovementController::class, 'destroyEvidence']);
        });

        Route::middleware('permission:quality-improvement.review')->post('/quality-improvements/{program}/evaluate', [QualityImprovementController::class, 'evaluate']);

        Route::middleware('permission:rtm.view')->group(function () {
            Route::get('/rtm/options', [RtmController::class, 'options']);
            Route::get('/rtm/meetings', [RtmController::class, 'index']);
            Route::get('/rtm/meetings/{rtmMeeting}', [RtmController::class, 'show']);
        });

        Route::middleware('permission:rtm.manage')->group(function () {
            Route::post('/rtm/meetings', [RtmController::class, 'store']);
            Route::put('/rtm/meetings/{rtmMeeting}', [RtmController::class, 'update']);
            Route::patch('/rtm/meetings/{rtmMeeting}/status', [RtmController::class, 'changeStatus']);
            Route::post('/rtm/meetings/{rtmMeeting}/actions', [RtmController::class, 'storeAction']);
            Route::put('/rtm/meetings/{rtmMeeting}/actions/{rtmAction}', [RtmController::class, 'updateAction']);
        });

        Route::middleware('permission:rtm.review')->group(function () {
            Route::post('/rtm/meetings/{rtmMeeting}/approve', [RtmController::class, 'approveMeeting']);
            Route::post('/rtm/meetings/{rtmMeeting}/actions/{rtmAction}/verify', [RtmController::class, 'verifyAction']);
        });

        Route::post('/self-evaluations/{selfEvaluation}/review', [SelfEvaluationController::class, 'review'])
            ->middleware('permission:self-evaluation.review');
    });
});
