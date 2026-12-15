<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Peticione;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PeticioneController extends Controller
{


    public function index()
    {
        $peticiones = Peticione::with(['user', 'categoria', 'files'])->paginate(4);
        $categorias = Categoria::all();

        return view('peticiones.index', compact('peticiones', 'categorias'));
    }

    public function show($id)
    {
        $peticione = Peticione::with(['user', 'categoria', 'files'])->findOrFail($id);

        $yaFirmada = Auth::check()
            && Auth::user()->firmas()->wherePivot('peticione_id', $peticione->id)->exists();

        $otras = Peticione::with(['user', 'files'])
            ->where('id', '!=', $peticione->id)
            ->take(4)
            ->get();

        return view('peticiones.show', compact('peticione', 'yaFirmada', 'otras'));
    }

    public function listMine(Request $request)
    {
        try {
            $user_id = Auth::user()->id;
            $peticiones = Peticione::with(['categoria', 'files'])->where('user_id', $user_id)->paginate(4);
        } catch (\Exception $exception) {
            return back()->withError($exception->getMessage())->withInput();
        }

        return view('peticiones.mine', compact('peticiones'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'titulo'       => 'required|max:255',
            'descripcion'  => 'required',
            'destinatario' => 'required',
            'categoria_id' => 'required|exists:categorias,id',
            'files'        => 'required|array|min:1',
            'files.*'      => 'file|mimetypes:image/jpeg,image/png,image/webp,image/gif,image/avif,image/bmp|max:5120',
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

        return redirect()->route('peticiones.index')->with('success', 'Petición creada correctamente.');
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

    public function create()
    {
        $categorias = Categoria::all();
        return view('peticiones.edit-add', compact('categorias'));
    }

    public function firmar($id)
    {
        try {
            $peticione = Peticione::findOrFail($id);
            $user = Auth::user();

            $res = $user->firmas()->syncWithoutDetaching([$peticione->id]);

            if (empty($res['attached'])) {
                return back()->with('error', 'Ya has firmado esta petición.');
            }

            $peticione->increment('firmantes');
        } catch (\Exception $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Petición firmada correctamente.');
    }


    public function edit($id)
    {
        $peticione = Peticione::with('files')->findOrFail($id);

        if ($peticione->user_id != Auth::id()) {
            abort(403, 'No puedes editar una petición que no es tuya.');
        }

        $categorias = Categoria::all();

        return view('peticiones.edit-add', compact('peticione', 'categorias'));
    }




    public function verCategoria($id)
    {
        $peticione = Peticione::findOrFail($id);
        $categoria = $peticione->categoria()->get();
        return response()->json(['message' => 'Categoria encontrada', 'data' => $peticione, $categoria], 200);
    }

    public function verFirmantes($id)
    {
        $peticione = Peticione::findOrFail($id);
        $user = $peticione->firmantes()->get();
        return response()->json(['message' => 'Firmantes encontrados', 'data' => $peticione->firmantes, $user], 200);
    }

    public function updateEstado(Request $request, $id)
    {
        $peticione = Peticione::findOrFail($id);
        $validator = Validator::make(request()->all(), [
            'estado' => 'required|in:aceptada,pendiente',
        ]);
        if ($validator->fails()) {
            return response()->json($validator->messages(), 400);
        }
        $peticione->estado = $request->input('estado');
        $peticione->save();
        return response()->json(['message' => 'Peticion actualizada', 'data' => $peticione], 200);
    }

    public function update(Request $request, $id)
    {
        $peticion = Peticione::with('files')->findOrFail($id);
        $this->authorize('update', $peticion);

        $request->validate([
            'titulo'           => 'required|string|max:255',
            'descripcion'      => 'required|string',
            'destinatario'     => 'required|string|max:255',
            'categoria_id'     => 'required|exists:categorias,id',
            'files'            => 'nullable|array',
            'files.*'          => 'file|mimetypes:image/jpeg,image/png,image/webp,image/gif,image/avif,image/bmp|max:5120',
            'eliminar_files'   => 'nullable|array',
            'eliminar_files.*' => 'integer|exists:files,id',
        ]);

        $rutasAntiguas = [];

        DB::beginTransaction();
        try {
            $peticion->titulo = $request->input('titulo');
            $peticion->descripcion = $request->input('descripcion');
            $peticion->destinatario = $request->input('destinatario');
            $peticion->categoria_id = $request->input('categoria_id');

            $res = $peticion->update();
            if (!$res) {
                DB::rollBack();
                return back()->with('error', 'Petición no actualizada')->withInput();
            }

            $idsEliminar = $request->input('eliminar_files', []);
            if (!empty($idsEliminar)) {
                $archivosAEliminar = $peticion->files()->whereIn('id', $idsEliminar)->get();
                foreach ($archivosAEliminar as $archivo) {
                    $rutasAntiguas[] = $archivo->file_path;
                    $archivo->delete();
                }
            }

            if ($request->hasFile('files')) {
                $res_file = $this->fileUpload($request, $peticion->id);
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

        return redirect()->route('peticiones.index')->with('success', 'Petición actualizada correctamente.');
    }

    public function destroy($id)
    {
        $peticione = Peticione::with('files')->findOrFail($id);

        if ($peticione->user_id != Auth::id()) {
            abort(403, 'No puedes eliminar una petición que no es tuya.');
        }

        if ($peticione->firmantes > 0) {
            return back()->with('error', 'No se puede borrar una petición que ya tiene firmas.');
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

        return redirect()->route('peticiones.mine')->with('success', 'Petición eliminada correctamente.');
    }
}
