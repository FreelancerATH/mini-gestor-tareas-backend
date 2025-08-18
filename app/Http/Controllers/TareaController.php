<?php

namespace App\Http\Controllers;

use App\Http\Requests\TareaRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\TaskRequest;
use App\Models\Tarea;
use App\Traits\ApiResponse;


class TareaController extends Controller
{
    use ApiResponse;


    public function index(Request $request)
    {
        try {

            $query = DB::table('tareas');

            //Aplicando filtros
            Tarea::applyStatusFilter($query, $request->status);
            Tarea::applySearchFilter($query, $request->search);

            //Ordenando datos
            $sortBy = $request->input('sort_by', 'created_at');
            $sortDir = $request->input('sort_dir', 'desc');
            Tarea::applySorting($query, $sortBy, $sortDir);

            //Paginacion
            $paginacion = $request->input('paginacion', 10);
            $tareas = $query->paginate($paginacion);

            return $this->successResponse([
                'data' => $tareas->items(),
                'paginacion' => [
                    'total' => $tareas->total(),
                    'paginacion' => $tareas->perPage(),
                    'current_page' => $tareas->currentPage(),
                    'last_page' => $tareas->lastPage(),
                    'from' => $tareas->firstItem(),
                    'to' => $tareas->lastItem(),
                    'next_page_url' => $tareas->nextPageUrl(),
                    'prev_page_url' => $tareas->previousPageUrl()
                ]
            ], 'Tareas obtenidas exitosamente');
        } catch (\Exception $e) {
            return $this->errorResponse('Error al obtener las tareas', 500, $e->getMessage());
        }
    }

    public function store(TareaRequest $request)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validated();

            // Datos para insertar
            $taskData = [
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'] ?? Tarea::STATUS_PENDING,
                'created_at' => now(),
                'updated_at' => now()
            ];

            $taskId = DB::table('tareas')->insertGetId($taskData);

            if (!$taskId) {
                throw new \Exception("No se pudo crear la tarea");
            }

            $task = DB::table('tareas')->find($taskId);

            DB::commit();

            return $this->successResponse($task, 'Tarea creada exitosamente', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Error al crear la tarea', 500, $e->getMessage());
        }
    }

    public function show($tarea_id)
    {
        try {
            $buscar_Tarea = DB::table('tareas')->find($tarea_id);

            if (!$buscar_Tarea) {
                return $this->errorResponse('Tarea no encontrada', 404);
            }

            return $this->successResponse($buscar_Tarea, 'Tarea obtenida exitosamente', 200);
        } catch (\Exception $e) {
            return $this->errorResponse('Error al obtener una  tarea', 500, $e->getMessage());
        }
    }

    public function update(TareaRequest $request, $tarea_id)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validated();

            $actualizando_Tarea = [
                'title' => $validated['title'],
                'updated_at' => now(),
            ];

            if (isset($validated['description'])) {
                $actualizando_Tarea['description'] = $validated['description'];
            }

            if (isset($validated['status'])) {
                $actualizando_Tarea['status'] = $validated['status'];
            }



            $affected = DB::table('tareas')->where('id', $tarea_id)->update($actualizando_Tarea);

            if ($affected === 0) {
                return $this->errorResponse('Tarea no encontrada', 404);
            }

            $tarea = DB::table('tareas')->find($tarea_id);

            DB::commit();

            return $this->successResponse($tarea, 'Tarea actualizada exitosamente');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Error al actualizar tarea', 500, $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {

            DB::beginTransaction();

            $affected = DB::table('tareas')->where('id', $id)->delete();

            if ($affected === 0) {
                return $this->errorResponse('Tarea no encontrada', 404);
            }

            DB::commit();

            return $this->successResponse(null, 'Tarea eliminada exitosamente');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Error al eliminar tarea', 500, $e->getMessage());
        }
    }

    /**
     * Marcar tarea como en proceso
     */
    public function markAsInProgress($id)
    {
        try {
            DB::beginTransaction();

            $tarea = DB::table('tareas')->find($id);

            if (!$tarea) {
                return $this->errorResponse('Tarea no encontrada', 404);
            }

            if ($tarea->status === Tarea::STATUS_IN_PROGRESS) {
                return $this->errorResponse('La tarea ya esta en  proceso', 400);
            }

            if ($tarea->status === Tarea::STATUS_COMPLETED || $tarea->status === Tarea::STATUS_CANCELLED) {
                return $this->errorResponse('No se puede poner en proceso una tarea completada o cancelada', 400);
            }

            $affected = DB::table('tareas')
                ->where('id', $id)
                ->where('status', Tarea::STATUS_PENDING)
                ->update([
                    'status' => Tarea::STATUS_IN_PROGRESS,
                    'updated_at' => now()
                ]);




            if ($affected === 0) {

                return $this->errorResponse('Tarea no encontrada', 404);
            }

            $task = DB::table('tareas')->find($id);

            DB::commit();

            return $this->successResponse($task, 'Tarea marcada como en proceso');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Error al actualizar la tarea', 500, $e->getMessage());
        }
    }

    /**
     * Marcar tarea como completada
     */
    public function markAsCompleted($id)
    {
        try {
            DB::beginTransaction();

            $affected = DB::table('tareas')
                ->where('id', $id)
                ->update([
                    'status' => Tarea::STATUS_COMPLETED,
                    'updated_at' => now()
                ]);

            if ($affected === 0) {
                return $this->errorResponse('Tarea no encontrada', 404);
            }

            $task = DB::table('tareas')->find($id);

            DB::commit();

            return $this->successResponse($task, 'Tarea marcada como completada');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Error al actualizar tarea', 500, $e->getMessage());
        }
    }

    /**
     * Marcar tarea como cancelada
     */
    public function markAsCancelled($id)
    {
        try {
            DB::beginTransaction();

            $affected = DB::table('tareas')
                ->where('id', $id)
                ->update([
                    'status' => Tarea::STATUS_CANCELLED,
                    'updated_at' => now()
                ]);

            if ($affected === 0) {
                return $this->errorResponse('Tarea no encontrada', 404);
            }

            $task = DB::table('tareas')->find($id);

            DB::commit();

            return $this->successResponse($task, 'Tarea marcada como cancelada');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Error al actualizar tarea', 500, $e->getMessage());
        }
    }

    protected function buildPagination($paginator)
    {
        return [
            'total' => $paginator->total(),
            'per_page' => $paginator->perPage(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'next_page_url' => $paginator->nextPageUrl(),
            'prev_page_url' => $paginator->previousPageUrl(),
        ];
    }
}
