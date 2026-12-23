<?php

namespace Tests\Unit\Architecture;

use Illuminate\Contracts\Queue\ShouldQueue;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ArchitectureTest extends TestCase
{
    private string $projectRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->projectRoot = dirname(__DIR__, 3);
    }

    public function test_presentation_does_not_depend_on_data_access_models(): void
    {
        $this->assertSame(
            [],
            $this->referencesForbiddenNamespaces('Presentation', ['App\\Src\\DataAccess\\Models\\'])
        );
    }

    public function test_data_access_does_not_depend_on_business_or_presentation(): void
    {
        $this->assertSame(
            [],
            $this->referencesForbiddenNamespaces('DataAccess', [
                'App\\Src\\Business\\',
                'App\\Src\\Presentation\\',
            ])
        );
    }

    public function test_business_does_not_depend_on_presentation(): void
    {
        $this->assertSame(
            [],
            $this->referencesForbiddenNamespaces('Business', ['App\\Src\\Presentation\\'])
        );
    }

    public function test_business_does_not_depend_on_illuminate_http(): void
    {
        $this->assertSame(
            [],
            $this->referencesForbiddenNamespaces('Business', ['Illuminate\\Http\\'])
        );
    }

    public function test_presentation_does_not_use_the_database_facade_directly(): void
    {
        $violations = [];

        foreach ($this->sourceFiles('Presentation') as $file) {
            $tokens = token_get_all(file_get_contents($file->getPathname()));

            foreach ($tokens as $index => $token) {
                if (is_array($token) && in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                    if (ltrim($token[1], '\\') === 'Illuminate\\Support\\Facades\\DB') {
                        $violations[] = $file->getRelativePathname();
                    }
                }

                if (is_array($token) && $token[0] === T_STRING && $token[1] === 'DB') {
                    $nextToken = $tokens[$index + 1] ?? null;

                    if (is_array($nextToken) && $nextToken[0] === T_DOUBLE_COLON) {
                        $violations[] = $file->getRelativePathname();
                    }
                }
            }
        }

        $this->assertSame([], array_unique($violations));
    }

    public function test_models_do_not_register_observers_or_policies_and_observer_directories_are_absent(): void
    {
        $violations = [];

        foreach ($this->sourceFiles('DataAccess/Models') as $file) {
            $tokens = token_get_all(file_get_contents($file->getPathname()));

            foreach ($tokens as $token) {
                if (is_array($token) && in_array(
                    $token[0],
                    [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED],
                    true
                )) {
                    $name = ltrim($token[1], '\\');
                    $nameParts = explode('\\', $name);
                    $attribute = end($nameParts);

                    if (in_array($attribute, ['ObservedBy', 'UsePolicy'], true)) {
                        $violations[] = $file->getRelativePathname();
                    }
                }
            }
        }

        $observerDirectories = [];

        foreach (Finder::create()->directories()->in($this->projectRoot.'/app/Src') as $directory) {
            if (strcasecmp(basename($directory->getPathname()), 'Observers') === 0) {
                $observerDirectories[] = $directory->getRelativePathname();
            }
        }

        $this->assertSame([], $violations);
        $this->assertSame([], array_values($observerDirectories));
    }

    public function test_business_exceptions_use_domain_exception_roots_and_are_not_http_exceptions(): void
    {
        $exceptionRoots = [
            'App\\Src\\Business\\Exceptions\\Base\\AuthenticationFailedException',
            'App\\Src\\Business\\Exceptions\\Base\\BusinessRuleViolationException',
            'App\\Src\\Business\\Exceptions\\Base\\InvalidStateTransitionException',
            'App\\Src\\Business\\Exceptions\\Base\\ResourceNotFoundException',
        ];
        $violations = [];

        foreach ($this->sourceFiles('Business/Exceptions') as $file) {
            if (str_starts_with($file->getRelativePathname(), 'Base/')) {
                continue;
            }

            $class = 'App\\Src\\Business\\Exceptions\\'.str_replace(
                ['/', '.php'],
                ['\\', ''],
                $file->getRelativePathname()
            );

            if (! class_exists($class)) {
                $violations[] = $file->getRelativePathname();

                continue;
            }

            $usesDomainRoot = false;

            foreach ($exceptionRoots as $exceptionRoot) {
                if (is_subclass_of($class, $exceptionRoot)) {
                    $usesDomainRoot = true;

                    break;
                }
            }

            if (! $usesDomainRoot || is_subclass_of($class, HttpExceptionInterface::class)) {
                $violations[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $violations);
    }

    public function test_presentation_class_names_follow_their_layer_conventions(): void
    {
        $violations = [];

        foreach ([
            'Http/Controllers' => 'Controller',
            'Http/Requests' => 'Request',
        ] as $directory => $suffix) {
            foreach ($this->sourceFiles('Presentation/'.$directory) as $file) {
                foreach ($this->declaredClassNames($file->getPathname()) as $className) {
                    if (! str_ends_with($className, $suffix)) {
                        $violations[] = $file->getRelativePathname();
                    }
                }
            }
        }

        foreach ($this->sourceFiles('Business/Policies') as $file) {
            foreach ($this->declaredClassNames($file->getPathname()) as $className) {
                if (! str_ends_with($className, 'Policy')) {
                    $violations[] = $file->getRelativePathname();
                }
            }
        }

        $this->assertSame([], array_unique($violations));
    }

    public function test_every_business_action_exposes_a_handle_method(): void
    {
        $violations = [];

        foreach ($this->sourceFiles('Business/Actions') as $file) {
            $class = 'App\\Src\\Business\\Actions\\'.str_replace(
                ['/', '.php'],
                ['\\', ''],
                $file->getRelativePathname()
            );

            if (trait_exists($class) || interface_exists($class)) {
                continue;
            }

            if (
                ! class_exists($class)
                || ! method_exists($class, 'handle')
                || ! (new \ReflectionMethod($class, 'handle'))->isPublic()
            ) {
                $violations[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $violations);
    }

    public function test_every_business_job_implements_should_queue(): void
    {
        $violations = [];

        foreach ($this->sourceFiles('Business/Jobs') as $file) {
            $class = 'App\\Src\\Business\\Jobs\\'.str_replace(
                ['/', '.php'],
                ['\\', ''],
                $file->getRelativePathname()
            );

            if (! class_exists($class) || ! is_subclass_of($class, ShouldQueue::class)) {
                $violations[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $violations);
    }

    /**
     * @param  list<string>  $forbiddenNamespaces
     * @return list<string>
     */
    private function referencesForbiddenNamespaces(string $layer, array $forbiddenNamespaces): array
    {
        $violations = [];

        foreach ($this->sourceFiles($layer) as $file) {
            foreach (token_get_all(file_get_contents($file->getPathname())) as $token) {
                if (! is_array($token) || ! in_array(
                    $token[0],
                    [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE],
                    true
                )) {
                    continue;
                }

                $name = ltrim($token[1], '\\');

                foreach ($forbiddenNamespaces as $forbiddenNamespace) {
                    if (str_starts_with($name, $forbiddenNamespace)) {
                        $violations[] = $file->getRelativePathname();

                        break;
                    }
                }
            }
        }

        return array_values(array_unique($violations));
    }

    /**
     * @return list<SplFileInfo>
     */
    private function sourceFiles(string $path): array
    {
        $directory = $this->projectRoot.'/app/Src/'.$path;

        if (! is_dir($directory)) {
            return [];
        }

        return iterator_to_array(Finder::create()->files()->name('*.php')->in($directory), false);
    }

    /**
     * @return list<string>
     */
    private function declaredClassNames(string $path): array
    {
        preg_match_all('/\bclass\s+([A-Za-z_][A-Za-z0-9_]*)/', file_get_contents($path), $matches);

        return $matches[1];
    }
}
