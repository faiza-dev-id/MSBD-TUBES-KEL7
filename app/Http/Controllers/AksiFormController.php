<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

class AksiFormController extends Controller
{
    private const ACTIONS = [
        'konfirmasiSiswa' => Siswa\AksiFormController::class,
        'pengajuanSiswa' => Siswa\AksiFormController::class,
        'catatanSimpan' => Wali\AksiFormController::class,
        'absensiSimpan' => Wali\AksiFormController::class,
        'raporSimpan' => Wali\AksiFormController::class,
        'raporFinalisasi' => Wali\AksiFormController::class,
        'persetujuanSimpan' => Wali\AksiFormController::class,
        'mutasiSimpan' => Kesiswaan\AksiFormController::class,
        'mutasiPutuskan' => Kesiswaan\AksiFormController::class,
        'mutasiRevisi' => Kesiswaan\AksiFormController::class,
        'mutasiBatalkan' => Kesiswaan\AksiFormController::class,
        'mutasiLampiran' => Kesiswaan\AksiFormController::class,
        'verifikasiSimpan' => Kesiswaan\AksiFormController::class,
        'pengingat' => Tu\AksiFormController::class,
        'periodeSimpan' => Tu\AksiFormController::class,
        'periodeTutup' => Tu\AksiFormController::class,
        'kenaikanSimpan' => Tu\AksiFormController::class,
        'dokumenSimpan' => Tu\AksiFormController::class,
        'dokumenNonaktif' => Tu\AksiFormController::class,
        'notifikasiBaca' => Publik\AksiFormController::class,
        'notifikasiBacaSemua' => Publik\AksiFormController::class,
        'berkasUlang' => Publik\AksiFormController::class,
        'jadwalSimpan' => Kurikulum\AksiFormController::class,
    ];

    public function __call(string $name, array $arguments): mixed
    {
        $controller = self::ACTIONS[$name] ?? null;

        if ($controller === null) {
            throw new \BadMethodCallException(sprintf('Method %s::%s does not exist.', self::class, $name));
        }

        $instance = app($controller);
        $parameters = (new \ReflectionMethod($instance, $name))->getParameters();
        $requestClass = null;

        if ($parameters !== []) {
            $parameterType = $parameters[0]->getType();
            $requestClass = $parameterType instanceof \ReflectionNamedType
                ? $parameterType->getName()
                : null;
        }

        if (
            isset($arguments[0])
            && $arguments[0] instanceof Request
            && $requestClass !== null
            && is_subclass_of($requestClass, FormRequest::class)
            && ! ($arguments[0] instanceof $requestClass)
        ) {
            $formRequest = $requestClass::createFrom($arguments[0]);
            $formRequest->setContainer(app());
            $formRequest->setRedirector(app(Redirector::class));
            $formRequest->validateResolved();
            $arguments[0] = $formRequest;
        }

        return $instance->$name(...$arguments);
    }
}
