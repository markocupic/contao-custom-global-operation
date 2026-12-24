![Alt text](docs/logo.png?raw=true "logo")


# Mehr Übersicht bei vielen Global Operations im Contao Backend
Falls ein Contao Backend Modul über viele globale Operationen verfügt, kann die Navigation schnell unübersichtlich werden.

Hier hilft diese Erweiterung für Contao. Die verschiedenen Menupunkte lassen sich thematisch grupieren und geordnet ausgeben.

## Voraussetzungen

- Contao 5.7 oder höher, inklusive Contao 6
- PHP 8.3 oder höher

![Alt text](docs/images/img.png?raw=true "logo")

## Konfiguration

Die Konfiguration erfolgt Contao-Typisch über das DCA. Beachten Sie dabei folgende zwei keys:

`custom_glob_op`:
Mit `custom_glob_op => true` aktivieren Sie customisierte Ausgabe des Menupunktes.
Mit dem Array `custom_glob_op_options => []` kann der Menupunnkt noch zusätzlich konfiguriert werden oder auch weggelassen werden.

```
	'global_operations' => [
        'all'                          => [
            'href'       => 'act=select',
            'class'      => 'header_edit_all',
            'attributes' => 'accesskey="e"',
        ],
        'glob_operation_one' => [
            'href'                   => 'action=glob_operation_one',
            'class'                  => 'glob_operation_one',
            'icon'                   => 'bundles/myawesomecontaobundle/icons/file-word-regular.svg',
            'custom_glob_op'         => true,
            'custom_glob_op_options' => ['add_to_menu_group' => 'my_menu_one', 'sorting' => 10],
        ],
        'glob_operation_two' => [
            'href'                   => 'action=glob_operation_two',
            'class'                  => 'glob_operation_one',
            'icon'                   => 'bundles/myawesomecontaobundle/icons/file-excel-regular.svg',
            'custom_glob_op'         => true,
            'custom_glob_op_options' => ['add_to_menu_group' => 'my_menu_one', 'sorting' => 20],
        ],
        'glob_operation_three' => [
            'href'                   => 'action=glob_operation_three',
            'class'                  => 'glob_operation_one',
            'icon'                   => 'bundles/myawesomecontaobundle/icons/file-pdf-regular.svg',
            'custom_glob_op'         => true,
            'custom_glob_op_options' => ['add_to_menu_group' => 'my_menu_two', 'sorting' => 30],
        ],
	],
```

## Deaktivierte Operationen

Eine globale Operation lässt sich im `button_callback` deaktivieren:

```php
#[AsCallback(table: 'tl_example', target: 'list.global_operations.glob_operation_one.button')]
public function globOperationOneButton(DataContainerOperation $operation): void
{
    if (!$this->security->isGranted('ROLE_ADMIN')) {
        $operation->disable();
    }
}
```

Contao gibt eine deaktivierte Operation ohne Link aus, mit ausgegrautem Icon und der Bezeichnung. Die Erweiterung
verschiebt sie genauso in das Menu wie eine aktive Operation.

- Contao ersetzt im Pfad des Icons `.svg` durch `--disabled.svg`. Zu jedem Icon muss deshalb eine zweite Datei
  vorhanden sein, z. B. `file-word-regular--disabled.svg` neben `file-word-regular.svg`.
- Eine deaktivierte Operation ohne Icon gibt Contao gar nicht aus. Sie erscheint dann auch nicht im Menu.
- Der Listeneintrag im Menu erhält die CSS-Klasse `disabled`.

## Technische Hinweise

- Die Erweiterung markiert die Operationen mit dem Attribut `data-customglobop` (am Link und am Listeneintrag) und
  verschiebt die von Contao gerenderten Listeneinträge vor die Auflistung.
- Operationen mit `custom_glob_op => true` werden als primäre Operationen gerendert (`primary => true`), sofern `primary`
  im DCA nicht selbst gesetzt ist. Nur so gibt Contao auch deaktivierte Operationen aus.
