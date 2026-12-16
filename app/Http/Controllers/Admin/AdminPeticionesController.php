<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\File;
use App\Models\Peticione;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminPeticionesController extends Controller
{
    public function index()
    {
        $peticiones = Peticione::paginate(5);
        return view('admin.peticiones.index', compact('peticiones'));
    }

    public function create()
    {
        $categorias = Categoria::all();
        return view('admin.peticiones.edit-add', compact('categorias'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'titulo'       => 'required|max:255',
            'descripcion'  => 'required',
            'destinatario' => 'required',
            'categoria_id' => 'required|exists:categorias,id',
            'files'        => 'required|array|min:1',
            'files.*'      => 'image|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ]);

        DB::beginTransaction();

        try {
            $categoria = Categoria::findOrFail($request->input('categoria_id'));
            $user = Auth::user();

            $peticione = new Peticione();
            $peticione->titulo = $request->input('titulo');
            $peticione->descripcion = $request->input('descripcion');
            $peticione->destinatario = $request->input('destinatario');
            $peticione->firmantes = 0;
            $peticione->estado = 'pendiente';

            $peticione->user()->associate($user);
            $peticione->categoria()->associate($categoria);
            $peticione->save();

            $res_file = $this->fileUpload($request, $peticione->id);

            if (!$res_file) {
                DB::rollBack();
                return back()->with('error', 'Error subida de los archivos')->withInput();
            }

            DB::commit();
        } catch (\Exception $exception) {
            DB::rollBack();
            return back()->with('error', $exception->getMessage())->withInput();
        }

        return redirect()->route('admin.peticiones.index')->with('success', 'Petición creada correctamente.');
    }

    public function fileUpload(Request $req, $peticione_id = null)
    {
        $files = $req->file('files');
        if (!$files || !is_array($files)) {
            return false;
        }

        foreach ($files as $index => $file) {
            $filename = time() . '_' . $index . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
                . '.' . $file->getClientOriginalExtension();

            $guardado = Storage::disk('public')->putFileAs('peticiones', $file, $filename);

            if (!$guardado) {
                return false;
            }

            $filePath = 'peticiones/' . $filename;

            $fileModel = new File();
            $fileModel->peticione_id = $peticione_id;
            $fileModel->name = $filename;
            $fileModel->file_path = $filePath;

            if (!$fileModel->save()) {
                return false;
            }
        }

        return true;
    }

    public function edit($id)
    {
        $peticione = Peticione::with('files')->findOrFail($id);
        $categorias = Categoria::all();

        return view('admin.peticiones.edit-add', compact('peticione', 'categorias'));
    }

    public function update(Request $request, $id)
    {
        $input = $request->all();
        $peticione = Peticione::with('files')->findOrFail($id);

        $request->validate([
            'titulo'           => 'required|string|max:255',
            'descripcion'      => 'required|string',
            'destinatario'     => 'required|string|max:255',
            'categoria_id'     => 'required|exists:categorias,id',
            'files'            => 'nullable|array',
            'files.*'          => 'image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'eliminar_files'   => 'nullable|array',
            'eliminar_files.*' => 'integer|exists:files,id',
        ]);

        $rutasAntiguas = [];

        DB::beginTransaction();
        try {
            $peticione->titulo = $request->input('titulo');
            $peticione->descripcion = $request->input('descripcion');
            $peticione->destinatario = $request->input('destinatario');
            $peticione->categoria_id = $input['categoria_id'];

            $res = $peticione->update();
            if (!$res) {
                DB::rollBack();
                return back()->with('error', 'Petición no actualizada')->withInput();
            }

            $idsEliminar = $request->input('eliminar_files', []);
            if (!empty($idsEliminar)) {
                $archivosAEliminar = $peticione->files()->whereIn('id', $idsEliminar)->get();
                foreach ($archivosAEliminar as $archivo) {
                    $rutasAntiguas[] = $archivo->file_path;
                    $archivo->delete();
                }
            }

            if ($request->hasFile('files')) {
                $res_file = $this->fileUpload($request, $peticione->id);
                if (!$res_file) {
                    DB::rollBack();
                    return back()->with('error', 'Error subiendo los archivos')->withInput();
                }
            }

            DB::commit();
        } catch (\Exception $exception) {
            DB::rollBack();
            return back()->with('error', $exception->getMessage())->withInput();
        }

        foreach ($rutasAntiguas as $ruta) {
            if (!$ruta) {
                continue;
            }
            $rutaLimpia = ltrim($ruta, '/');
            Storage::disk('public')->delete($rutaLimpia);

            $rutaPublica = public_path($rutaLimpia);
            if (file_exists($rutaPublica)) {
                @unlink($rutaPublica);
            }
        }

        return redirect()->route('admin.peticiones.index')->with('success', 'Petición actualizada correctamente.');
    }

    public function destroy(Request $request, $id)
    {
        $peticione = Peticione::with('files')->findOrFail($id);

        if ($peticione->firmantes > 0) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Error peticion firmada no se puede borrar'], 409);
            }
            return back()->with('error', 'Error: no se puede borrar una petición que ya tiene firmas.');
        }

        $rutasAntiguas = [];

        DB::beginTransaction();
        try {
            foreach ($peticione->files as $archivo) {
                $rutasAntiguas[] = $archivo->file_path;
                $archivo->delete();
            }

            $peticione->delete();
            DB::commit();
        } catch (\Exception $exception) {
            DB::rollBack();
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 500);
            }
            return back()->with('error', $exception->getMessage());
        }

        foreach ($rutasAntiguas as $ruta) {
            if (!$ruta) {
                continue;
            }
            $rutaLimpia = ltrim($ruta, '/');
            Storage::disk('public')->delete($rutaLimpia);

            $rutaPublica = public_path($rutaLimpia);
            if (file_exists($rutaPublica)) {
                @unlink($rutaPublica);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Peticion eliminada', 'data' => $peticione], 200);
        }

        return redirect()->route('admin.peticiones.index')->with('success', 'Petición eliminada correctamente.');
    }


    public function show($id)
    {
        $peticione = Peticione::with(['user', 'categoria', 'files'])->findOrFail($id);
        $categorias = Categoria::all();

        return view('admin.peticiones.show', compact('peticione', 'categorias'));
    }

    public function cambiarEstado($id)
    {
        $peticione = Peticione::findOrFail($id);

        $peticione->estado = ($peticione->estado === 'aceptada') ? 'pendiente' : 'aceptada';
        $peticione->save();

        return redirect()->route('admin.peticiones.index')
            ->with('success', 'Estado actualizado a ' . $peticione->estado . '.');
    }
}
