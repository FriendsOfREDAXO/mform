<?php

/**
 * @author Joachim Doerr
 * @package redaxo5
 * @license MIT
 */

namespace FriendsOfRedaxo\MForm\Parser;

use Dom\Element;
use Dom\HTMLCollection;
use Dom\HTMLDocument;
use Exception;
use FriendsOfRedaxo\MForm;
use FriendsOfRedaxo\MForm\A11y\MediaMetaChecker;
use FriendsOfRedaxo\MForm\DTO\MFormElement;
use FriendsOfRedaxo\MForm\DTO\MFormItem;
use FriendsOfRedaxo\MForm\FlexRepeater\MFormFlexRepeaterRenderer;
use FriendsOfRedaxo\MForm\Handler\MFormAttributeHandler;
use FriendsOfRedaxo\MForm\Repeater\MFormRepeaterHelper;
use FriendsOfRedaxo\MForm\Template\MFormFieldTypeCore;
use FriendsOfRedaxo\MForm\Template\MFormLabelRenderer;
use FriendsOfRedaxo\MForm\Template\MFormLayoutCore;
use FriendsOfRedaxo\MForm\Template\MFormTagsWidget;
use FriendsOfRedaxo\MForm\Template\MFormWrapperRenderer;
use FriendsOfRedaxo\MForm\FieldType\FieldRenderContext;
use FriendsOfRedaxo\MForm\FieldType\FieldTypeRegistry;
use FriendsOfRedaxo\MForm\Utils\HtmlFragment;
use FriendsOfRedaxo\MForm\Utils\MFormFormGroupHelper;
use FriendsOfRedaxo\MForm\Utils\MFormGroupExtensionHelper;
use FriendsOfRedaxo\MForm\Utils\MFormItemManipulator;
use rex_addon;
use rex_clang;
use rex_extension;
use rex_extension_point;
use rex_fragment;
use rex_i18n;
use rex_logger;
use rex_var_custom_link;
use rex_var_custom_link_multi;
use rex_var_custom_linklist;
use rex_var_custom_medialist;
use rex_var_link;
use rex_var_linklist;
use rex_var_medialist;
use rex_var_media;
use rex_view;

use function array_key_exists;
use function count;
use function in_array;
use function is_array;
use function is_int;
use function is_string;
use function sprintf;

use const COUNT_RECURSIVE;
use const ENT_QUOTES;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

class MFormParser
{
    /** @var array<string> */
    protected array $elements = [];
    /** @var array<string, mixed> */
    protected array $values = [];
    /** @var array<string, mixed> */
    protected array $obj = [];
    protected bool $debug = false;

    protected string $theme = 'mform';

    /**
     * @param array<int|string, MFormItem|MForm> $items
     * @param array<int, int|string> $skipKeys
     */
    private function openRepeaterElement(MFormItem $item, int|string $key, array $items, array &$skipKeys = []): void
    {
        $this->openFlexRepeaterElement($item, $key, $items, $skipKeys);
    }

    private function closeRepeaterElement(MFormItem $item): void
    {
        $this->closeFlexRepeaterElement($item);
    }

    /**
     * @param array<int|string, MFormItem|MForm> $items
     * @param array<int, int|string> $skipKeys
     */
    private function openFlexRepeaterElement(MFormItem $item, int|string $key, array $items, array &$skipKeys = []): void
    {
        // Wichtig: Keine Default-Manipulationen fuer den Flex-Repeater selbst.
        // setVarAndIds() escaped String-Werte per htmlspecialchars(); das wuerde
        // den JSON-String des Repeaters ungueltig machen (json_decode => [] beim Reload).

        $attrs = $item->getAttributes();
        $varId = $item->getVarId();

        $repeaterId = 'mfr_' . uniqid('', false);

        if (is_array($varId)) {
            $fieldName = 'REX_INPUT_VALUE[' . implode('][', $varId) . ']';
        } else {
            $varIdString = (string) $varId;
            if (str_starts_with($varIdString, '[')) {
                $fieldName = 'REX_INPUT_VALUE' . $varIdString;
            } else {
                $fieldName = 'REX_INPUT_VALUE[' . $varIdString . ']';
            }
        }

        $currentValue = $item->getValue();
        if (is_array($currentValue)) {
            $jsonValue = json_encode($currentValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } elseif (is_string($currentValue) && '' !== $currentValue) {
            $decoded = json_decode($currentValue, true);
            $jsonValue = is_array($decoded) ? $currentValue : '[]';
        } else {
            $jsonValue = '[]';
        }

        // Speicherformat (#452): 1 = Liste (Standard, unveraendert), 2 = Umschlag {"__v":2,"items":[...]}.
        $dataVersion = (int) ($attrs['data_version'] ?? MFormRepeaterHelper::DATA_VERSION_LIST) >= MFormRepeaterHelper::DATA_VERSION_ENVELOPE ? MFormRepeaterHelper::DATA_VERSION_ENVELOPE : MFormRepeaterHelper::DATA_VERSION_LIST;

        $btnText = $attrs['btn_text'] ?? rex_i18n::msg('mform_flex_repeater_add');
        $btnClass = ' ' . ($attrs['btn_class'] ?? 'btn-primary');
        $copyPaste = !isset($attrs['copy_paste']) || $attrs['copy_paste'];
        $label = '';
        if ('' !== $item->getLabel() && [] !== $item->getLabel()) {
            $labelStr = MFormLabelRenderer::resolveLabelValue($item->getLabel());
            // Labels sind Entwickler-kontrolliert und duerfen HTML enthalten (z. B. FontAwesome-Icons).
            $label = '<label class="mfr-label">' . $labelStr . ' <span class="mfr-count" aria-live="polite"></span></label>';
        }

        $min = (int) ($attrs['min'] ?? 0);
        $max = (int) ($attrs['max'] ?? 0);
        $collapsed = isset($attrs['collapsed']) && $attrs['collapsed'] ? 'true' : 'false';
        $firstOpen = isset($attrs['first_open']) && $attrs['first_open'] ? 'true' : 'false';
        $showToggleAll = !isset($attrs['show_toggle_all']) || $attrs['show_toggle_all'] ? 'true' : 'false';
        // show_add_button => false: Toolbar-Buttons "Hinzufuegen" nur zeigen, solange
        // der Repeater leer ist -- danach reicht das "+" am Item (Issue #442).
        // "show_add_buttons" (Plural, wie im Issue vorgeschlagen) wird als Alias akzeptiert.
        $showAddButtonAttr = $attrs['show_add_button'] ?? $attrs['show_add_buttons'] ?? true;
        $showAddButton = $showAddButtonAttr ? 'true' : 'false';
        $open = !isset($attrs['open']) || $attrs['open'] ? 'true' : 'false';
        $defaultCount = isset($attrs['default_count']) ? (int) $attrs['default_count'] : 0;
        $confirmDelete = !isset($attrs['confirm_delete']) || $attrs['confirm_delete'] ? 1 : 0;
        $confirmDeleteMsg = isset($attrs['confirm_delete_msg'])
            ? (string) $attrs['confirm_delete_msg']
            : (string) rex_i18n::msg('mform_repeater_remove_group_confirm_msg');

        $addonDebug = (int) ((bool) rex_addon::get('mform')->getConfig('debug', false));

        // Layout: horizontal (default, Label links / Feld rechts via Bootstrap col-sm-3/col-sm-9)
        // | vertical (gestapelt) | inline (kompakt gestapelt)
        $layout = isset($attrs['layout']) ? (string) $attrs['layout'] : 'horizontal';
        if (!in_array($layout, ['horizontal', 'vertical', 'inline'], true)) {
            $layout = 'horizontal';
        }
        // Ueberschrift je Eintrag: Vorlage mit {n} (laufende Nummer) und {feld} (Feldwert), z. B. "Abschnitt {n}: {title}"
        $itemTitle = isset($attrs['item_title']) ? trim((string) $attrs['item_title']) : '';

        $innerForm = null;
        foreach ($items as $k => $itm) {
            if ($k > $key && $itm instanceof MForm) {
                $innerForm = $itm;
                $skipKeys[] = $k;
                break;
            }
        }

        $templateHtml = '';
        if (null !== $innerForm) {
            $templateHtml = MFormFlexRepeaterRenderer::renderTemplate($innerForm, 1);
        }

        $this->elements[] = sprintf(
            '<div class="mfr-container" id="%s" data-mfr-field-name="%s" data-mfr-min="%d" data-mfr-max="%d" data-mfr-collapsed="%s" data-mfr-first-open="%s" data-mfr-show-toggle-all="%s" data-mfr-show-add-button="%s" data-mfr-open="%s" data-mfr-default-count="%d" data-mfr-confirm-delete="%d" data-mfr-confirm-delete-msg="%s" data-mfr-debug="%d" data-mfr-copy-paste="%d" data-mfr-layout="%s" data-mfr-data-version="%d" data-mfr-item-title="%s">',
            htmlspecialchars($repeaterId, ENT_QUOTES),
            htmlspecialchars($fieldName, ENT_QUOTES),
            $min,
            $max,
            $collapsed,
            $firstOpen,
            $showToggleAll,
            $showAddButton,
            $open,
            $defaultCount,
            $confirmDelete,
            htmlspecialchars($confirmDeleteMsg, ENT_QUOTES),
            $addonDebug,
            $copyPaste ? 1 : 0,
            htmlspecialchars($layout, ENT_QUOTES),
            $dataVersion,
            htmlspecialchars($itemTitle, ENT_QUOTES),
        );

        $copyPasteButtons = $copyPaste ? sprintf(
            '<button type="button" class="btn btn-xs mfr-btn-copy" title="%s"><i class="rex-icon fa-copy"></i></button><button type="button" class="btn btn-xs mfr-btn-paste-after" title="%s" style="display:none"><i class="rex-icon fa-paste"></i></button>',
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_copy'), ENT_QUOTES),
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_paste_after'), ENT_QUOTES),
        ) : '';

        $pasteButtonTop = $copyPaste ? sprintf(
            '<button type="button" class="btn btn-default mfr-btn-paste-start" title="%s" style="display:none"><i class="rex-icon fa-paste"></i> %s</button>',
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_paste_start'), ENT_QUOTES),
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_paste_label'), ENT_QUOTES),
        ) : '';

        $pasteButtonBottom = $copyPaste ? sprintf(
            '<button type="button" class="btn btn-default mfr-btn-paste" title="%s" style="display:none"><i class="rex-icon fa-paste"></i> %s</button>',
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_paste'), ENT_QUOTES),
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_paste_label'), ENT_QUOTES),
        ) : '';

        $clearClipboardButton = $copyPaste ? sprintf(
            '<button type="button" class="btn btn-default mfr-btn-clipboard-clear" title="%1$s" aria-label="%1$s" data-toggle="tooltip" data-placement="top" style="display:none"><span class="mfr-copy-off-icon"><i class="rex-icon fa-copy"></i><i class="rex-icon fa-times mfr-copy-off-x"></i></span></button>',
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_clipboard_clear'), ENT_QUOTES),
        ) : '';

        $toggleAllButton = sprintf(
            '<button type="button" class="btn btn-default mfr-btn-toggle-all" title="%s"><i class="rex-icon fa-square-o"></i> %s</button>',
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_toggle_all'), ENT_QUOTES),
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_toggle_all'), ENT_QUOTES),
        );

        $toolbarToggle = ('true' === $showToggleAll) ? $toggleAllButton : '';
        $toolbarAdd = sprintf(
            '<button type="button" class="btn btn-mform-repeater%s mfr-btn-add"><i class="rex-icon fa-plus-circle"></i> %s</button>',
            htmlspecialchars($btnClass, ENT_QUOTES),
            htmlspecialchars($btnText, ENT_QUOTES),
        );
        // Kopfzeile: Label mit Anzahl links, Aktionen rechts. Unten nur der Hinzufuegen-Streifen
        // (plus Einfuegen/Zwischenablage, solange kopiert wird).
        $toolbarGroupTop = '<div class="btn-group">' . $toolbarToggle . $toolbarAdd . $pasteButtonTop . $clearClipboardButton . '</div>';
        $toolbarGroupBottom = $toolbarAdd . $pasteButtonBottom . $clearClipboardButton;

        $this->elements[] = '<div class="mfr-header">' . $label . '<div class="mfr-toolbar mfr-toolbar-top">' . $toolbarGroupTop . '</div></div>';
        // Einleitender Text unter der Kopfzeile (Option description, darf HTML enthalten)
        $description = trim((string) ($attrs['description'] ?? ''));
        if ('' !== $description) {
            $this->elements[] = '<p class="mfr-description">' . $description . '</p>';
        }

        $this->elements[] = '<div class="mfr-items-list"></div>';

        $this->elements[] = sprintf(
            '<template class="mfr-item-template"><div class="mfr-item"><div class="mfr-item-header"><span class="mfr-item-drag" title="Verschieben"><i class="rex-icon fa-bars"></i></span><span class="mfr-item-title"></span><div class="mfr-item-actions"><button type="button" class="btn btn-xs mfr-btn-up" title="%s"><i class="rex-icon fa-chevron-up"></i></button><button type="button" class="btn btn-xs mfr-btn-down" title="%s"><i class="rex-icon fa-chevron-down"></i></button><button type="button" class="btn btn-xs mfr-btn-add-after" title="%s"><i class="rex-icon fa-plus"></i></button>%s<button type="button" class="btn btn-xs mfr-btn-visibility" title="%s"><i class="rex-icon fa-eye"></i></button><button type="button" class="btn btn-xs mfr-btn-collapse" title="%s"><i class="rex-icon fa-square-o"></i></button><button type="button" class="btn btn-xs btn-danger mfr-btn-remove" title="%s"><i class="rex-icon fa-trash"></i></button></div></div><div class="mfr-item-body mform form-horizontal">%s</div></div></template>',
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_move_up'), ENT_QUOTES),
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_move_down'), ENT_QUOTES),
            htmlspecialchars($btnText, ENT_QUOTES),
            $copyPasteButtons,
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_visibility'), ENT_QUOTES),
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_toggle'), ENT_QUOTES),
            htmlspecialchars(rex_i18n::msg('mform_flex_repeater_remove'), ENT_QUOTES),
            $templateHtml,
        );

        $this->elements[] = '<div class="mfr-toolbar mfr-toolbar-bottom">' . $toolbarGroupBottom . '</div>';

        if ($this->debug) {
            $this->elements[] = sprintf(
                '<textarea name="%s" class="mfr-value" style="width:100%%;height:150px;font-family:monospace;font-size:12px">%s</textarea>',
                htmlspecialchars($fieldName, ENT_QUOTES),
                htmlspecialchars((string) $jsonValue, ENT_QUOTES),
            );
        } else {
            $this->elements[] = sprintf(
                '<input type="hidden" name="%s" class="mfr-value" value="%s">',
                htmlspecialchars($fieldName, ENT_QUOTES),
                htmlspecialchars((string) $jsonValue, ENT_QUOTES),
            );
        }
    }

    private function closeFlexRepeaterElement(MFormItem $item): void
    {
        $this->elements[] = '</div><!-- /mfr-container -->';
    }

    /**
     * @param array<int|string, MFormItem|MForm> $items
     */
    private function openWrapperElement(MFormItem $item, int|string $key, array $items): void
    {
        $element = new MFormElement();
        $attributes = $item->getAttributes();
        $removeAttributes = [];
        $modalBtnClass = '';

        // MODAL MANIPULATIONS – raw label text needed, no <label> wrapper
        if ('modal' == $item->getType()) {
            $labelRaw = $item->getLabel();
            if ('' !== $labelRaw && [] !== $labelRaw) {
                $labelStr = MFormLabelRenderer::resolveLabelValue($labelRaw);
                $element->setLabel($labelStr);
            }
            $removeAttributes = ['data-modal-btn-class'];
            $element->setId('mform-modal-' . uniqid('', false));
            // Button-Klasse geht als Element-Klasse ans Fragment (unten statt der Item-Klasse gesetzt).
            $modalBtnClass = (string) ($attributes['data-modal-btn-class'] ?? '');
        } elseif ('' !== $item->getLabel() && [] !== $item->getLabel()) {
            $element->setLabel($this->parseElement($this->createLabelElement($item->setId('uid_' . uniqid())), 'base'));
        }

        if ('' !== $item->getLegend()) {
            $legendElement = new MFormElement();
            $legendElement->setType('legend')
                ->setLegend($item->getLegend());
            $element->setLegend($this->parseElement($legendElement, 'wrapper'));
        }

        // COLLAPSE MANIPULATIONS
        if ('collapse' == $item->getType()) {
            $removeAttributes = ['data-group-hide-toggle-links', 'data-group-accordion', 'data-group-open-collapse'];
            $openCollapse = MFormLayoutCore::isCollapseOpen($attributes);
            $isAccordion = MFormLayoutCore::isCollapseAccordion($attributes);
            $hideToggle = MFormLayoutCore::shouldHideCollapseToggle($attributes, '' !== MFormLabelRenderer::resolveLabelValue($item->getLabel()));

            $buttonAttributes = [
                'data-toggle' => 'collapse',
                'data-collapse-open' => $openCollapse ? 1 : 0,
                'aria-expanded' => $openCollapse ? 'true' : 'false',
            ];
            if ($isAccordion) {
                unset($buttonAttributes['data-collapse-open']);
            }
            if ('true' == $buttonAttributes['aria-expanded']) {
                $item->setClass(MFormLayoutCore::appendClass($item->getClass(), 'in'));
            }
            $collapseButton = new MFormElement();
            $collapseButton->setType('collapse-button')
                ->setClass($hideToggle ? ' hidden' : '')
                ->setAttributes($this->parseAttributes($buttonAttributes))
                ->setValue(MFormLabelRenderer::resolveLabelValue($item->getLabel()));
            $element->setLabel($this->parseElement($collapseButton, 'wrapper')); // add parsed legend to collapse element
        }

        if ('start-group-collapse' == $item->getType()) {
            $removeAttributes = ['data-group-collapse-id'];
        }

        // COLUMN GROUP MANIPULATIONS
        if ('start-group-column' == $item->getType()) {
            $rowClass = MFormLayoutCore::consumeColumnGroupRowClass($attributes);
            if ('' !== $rowClass) {
                $item->setClass(MFormLayoutCore::appendClass($item->getClass(), $rowClass));
            }
        }

        // TAB MANIPULATIONS
        if ('start-group-tab' == $item->getType()) {
            $nav = [];
            foreach ($items as $k => $itm) {
                if ($itm instanceof MFormItem && $k > $key && ($itm->getGroup() == $item->getGroup() && 'tab' == $itm->getType())) {
                    // add navigation item
                    $element = new MFormElement();
                    $element->setType('tabnavli')
                        ->setValue($itm->getGroup() . $itm->getGroupCount() . '_' . (string) $item->getGroupKey())
                        ->setLabel(MFormLayoutCore::tabNavLabel($itm->getAttributes(), MFormLabelRenderer::resolveLabelValue($itm->getLabel())))
                        ->setClass(MFormLayoutCore::buildTabNavClass($itm->getAttributes()));
                    $nav[] = $this->parseElement($element, 'wrapper');
                }
            }
            $element->setElement(implode('', $nav));

            $item->setClass(MFormLayoutCore::tabGroupClass($item->getClass(), $attributes));
        }
        if ('tab' == $item->getType()) {
            $attributes['data-tab-group-nav-tab-id'] = $item->getGroup() . $item->getGroupCount() . '_' . $item->getGroupKey();
            if (MFormLayoutCore::isTabActive($attributes)) {
                $item->setClass(MFormLayoutCore::appendClass($item->getClass(), 'active'));
            }

            MFormLayoutCore::stripTabMetaAttributes($attributes);
        }

        if (count($removeAttributes) > 0) {
            foreach ($removeAttributes as $key) {
                if (isset($attributes[$key])) {
                    unset($attributes[$key]);
                }
            }
        } // remove group data tags

        $element->setType($item->getType())
            ->setAttributes($this->parseAttributes($attributes))
            ->setClass('modal' === $item->getType() ? $modalBtnClass : $item->getClass());

        $this->elements[] = $this->parseElement($element, 'wrapper');
    }

    private function closeWrapperElement(string $type): void
    {
        $element = new MFormElement();
        $element->setType($type);
        $this->elements[] = $this->parseElement($element, 'wrapper');
    }

    /**
     * @description create any no input inline element [html|headline|description]
     */
    private function generateLineElement(MFormItem $item): void
    {
        // create templateElement object
        $element = new MFormElement();
        $element->setOutput(is_string($item->getValue()) ? $item->getValue() : '')
            ->setAttributes($this->parseAttributes($item->getAttributes()))
            ->setClass($item->getClass()) // set output to replace in template
            ->setType($item->getType())
            ->setFull($item->isFull());

        // add to output element array
        $this->elements[] = $this->parseElement($element, 'base');
    }

    /**
     * @description helper method to create hidden input elements
     */
    private function generateHiddenInputElement(MFormItem $item): void
    {
        // default manipulations
        $this->executeDefaultManipulations($item);

        // create element
        $element = new MFormElement();
        // add all replacement elements for template parsing
        $element->setId($item->getId())
            ->setVarId($this->varIdStr($item))
            ->setValue((string) ((is_array($item->getValue())) ? implode('', $item->getValue()) : $item->getValue()))
            ->setType($item->getType())
            ->setClass($item->getClass())
            ->setAttributes($this->parseAttributes($item->getAttributes())); // parse attributes for use in templates

        // add to output element array
        $this->elements[] = $this->parseElement($element, 'input');
    }

    /**
     * @description helper method to create input text elements
     */
    private function generateInputElement(MFormItem $item): void
    {
        $datalist = '';

        if (MFormFieldTypeCore::isReadonlySimpleInputType($item->getType())) { // is readonly
            MFormAttributeHandler::addAttribute($item, 'readonly', 'readonly'); // add attribute readonly
        }

        // datalist?
        if ($item->getOptions()) {
            $item->setAttributes(array_merge($item->getAttributes(), ['list' => 'list' . $item->getId()]));

            $optionElements = '';
            foreach ($item->getOptions() as $key => $value) {
                $optionElements .= $this->createOptionElement($item, $value, (!is_int($key)) ? 'label="' . htmlspecialchars((string) $key, ENT_QUOTES) . '"' : '', 'datalist-option', false);
            }
            $element = new MFormElement();
            $element->setOptions($optionElements)
                ->setId('list' . $item->getId())
                ->setType('datalist');
            $datalist = $this->parseElement($element, 'input');
        }

        // default manipulations
        $this->executeDefaultManipulations($item);

        // create element
        $element = new MFormElement();
        $normalizedType = MFormFieldTypeCore::normalizeSimpleInputType($item->getType()) ?? $item->getType();
        // add all replacement elements for template parsing
        $element->setId($item->getId())
            ->setVarId($this->varIdStr($item))
            ->setValue((string) ((is_array($item->getValue())) ? implode('', $item->getValue()) : $item->getValue()))
            ->setType($normalizedType)
            ->setClass($item->getClass())
            ->setDatalist($datalist)
            ->setAttributes($this->parseAttributes($item->getAttributes())); // parse attributes for use in templates

        // create templateElement object
        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'))
            ->setElement($this->parseElement($element, 'input'))
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        // add to output element array
        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    /**
     * @description helper method to create textarea elements
     */
    private function generateAreaElement(MFormItem $item): void
    {
        // set type specific vars
        if (MFormFieldTypeCore::isReadonlyTextareaType($item->getType())) {
            MFormAttributeHandler::addAttribute($item, 'readonly', 'readonly'); // add attribute readonly
        }

        // default manipulations
        $this->executeDefaultManipulations($item);

        // create element
        $element = new MFormElement();
        $normalizedType = MFormFieldTypeCore::normalizeTextareaType($item->getType()) ?? $item->getType();
        // add all replacement elements for template parsing
        $element->setId($item->getId())
            ->setVarId($this->varIdStr($item))
            ->setValue((string) ((is_array($item->getValue())) ? implode('', $item->getValue()) : $item->getValue()))
            ->setType($normalizedType)
            ->setClass($item->getClass())
            ->setAttributes($this->parseAttributes($item->getAttributes()));

        // create templateElement object
        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'))
            ->setElement($this->parseElement($element, 'textarea'))
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        // add to output element array
        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    /**
     * @description helper method to create select or multiselect element
     */
    private function generateOptionsElement(MFormItem $item): void
    {
        // default manipulations
        $this->executeDefaultManipulations($item);

        // init option element string
        $optionElements = '';
        $attributes = $item->getAttributes();
        MFormLayoutCore::ensureSelectpickerContainer($attributes, $item->getClass());
        if (count($item->getToggleOptions()) > 0) {
            $attributes = array_merge(['data-toggle' => 'collapse'], $attributes);
        }
        $itemAttributes = $this->parseAttributes($attributes); // parse attributes for output

        if ($item->isMultiple() && is_array($item->getValue())
            && count($item->getValue()) == count($item->getValue(), COUNT_RECURSIVE)) {
            $item->setValue(implode(',', $item->getValue()));
        }

        // options must be given
        if (count($item->getOptions()) > 0) {
            // size count
            $count = 0;
            foreach ($item->getOptions() as $key => $value) {
                // is value label we have an opt group
                if (is_array($value)) {
                    // optGroup set
                    $optGroupLabel = $key;
                    $optElements = '';
                    ++$count; // + for group label
                    // create options
                    foreach ($value as $vKey => $vValue) {
                        ++$count;
                        $disabled = false;
                        $toggle = '';
                        if (in_array($vKey, $item->getDisabledOptions())) {
                            $disabled = true;
                        }
                        if (array_key_exists($vKey, $item->getToggleOptions())) {
                            $toggle = $item->getToggleOptions()[$vKey];
                        }
                        $optElements .= $this->createOptionElement($item, $vKey, $vValue, 'option', true, $disabled, $toggle);
                    }

                    // create opt group element
                    $groupElement = new MFormElement();
                    $groupElement->setOptions($optElements)
                        ->setLabel(self::escapeOptionLabel($optGroupLabel))
                        ->setType('optgroup');

                    $optionElements .= $this->parseElement($groupElement, 'select');
                } else {
                    ++$count;
                    $disabled = false;
                    $toggle = '';
                    if (in_array($key, $item->getDisabledOptions())) {
                        $disabled = true;
                    }
                    if (array_key_exists($key, $item->getToggleOptions())) {
                        $toggle = $item->getToggleOptions()[$key];
                    }
                    $optionElements .= $this->createOptionElement($item, $key, $value, 'option', true, $disabled, $toggle);
                }
            }
            // is size full
            if ('full' == $item->getSize()) {
                // use count to replace #sizefull# placeholder
                $itemAttributes = str_replace('#sizefull#', (string) $count, $itemAttributes);
            }
        }

        // create element
        $element = new MFormElement();
        $element->setId($item->getId())
            ->setVarId($this->varIdStr($item))
            ->setType($item->getType())
            ->setValue((string) ((is_array($item->getValue())) ? implode('', $item->getValue()) : $item->getValue()))
            ->setAttributes($itemAttributes)
            ->setClass($item->getClass())
            ->setOptions($optionElements);

        if ($item->isMultiple()) {
            $element->setVarId($this->varIdStr($item) . '[]');
        }

        // create templateElement object
        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'))
            ->setElement($this->parseElement($element, 'select'))
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        // add to output element array
        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    /**
     * @description helper method to create option elements
     */
    /**
     * @param string|array<mixed> $toggle
     */
    private function createOptionElement(MFormItem $item, int|string $key, mixed $value, string $templateType = 'option', bool $selected = true, bool $disabled = false, string|array $toggle = ''): string
    {
        // create element - Schluessel und Beschriftung sind Text, kein HTML - sie stammen oft aus Redaktionsdaten
        // (setSqlOptions, Optionen aus Slices/YForm). Bei datalist-option ist $value bereits ein
        // fertiges Attribut (label="…"), das der Aufrufer escaped.
        $element = new MFormElement();
        $element->setValue(htmlspecialchars((string) $key, ENT_QUOTES))// set option key
        ->setLabel('datalist-option' === $templateType ? (string) $value : self::escapeOptionLabel($value)) // set option label
        ->setType($templateType);

        if ('' !== $toggle && [] !== $toggle) {
            $attributes = [];
            if (is_array($toggle) && 2 == count($toggle)) {
                $attributes[':data-toggle-item'] = $toggle[1];
                $toggle = null;
            }
            if (is_string($toggle)) {
                $attributes['data-toggle-item'] = $toggle;
            }
            if (count($attributes) > 0) {
                $element->setAttributes($this->parseAttributes($attributes));
            }
        }

        $itemValue = $item->getValue();

        // is mode edit and item multiple
        if ('edit' == $item->getMode() && $item->isMultiple()) {
            // explode the hidden value string
            if (is_string($itemValue)) {
                foreach (explode(',', $itemValue) as $iValue) {
                    if ($key == $iValue) { // check is the option key in the hidden string
                        $itemValue = $iValue; // set new item value
                    }
                }
            }
        }
        /* Selected fix @skerbis @dtpop @MC-PMOE */
        if ($item->multiple && '' !== $item->stringValue) {
            $itemsSelected = json_decode($item->stringValue, true);
            $itemsDefaultValue = explode(',', $item->getDefaultValue());

            $current = explode('][', trim($this->varIdStr($item), '[]'));

            // JSON Values 1.x
            if (isset($current[1]) && isset($itemsSelected[$current[1]]) && is_array($itemsSelected[$current[1]]) && (in_array((string) $key, $itemsSelected[$current[1]]) || ('add' == $item->getMode() && in_array((string) $key, $itemsDefaultValue)))) {
                $element->setAttributes($element->attributes . ' selected');

                // JSON Values 1.x.x
            } elseif (isset($current[2]) && isset($itemsSelected[$current[1]][$current[2]]) && is_array($itemsSelected[$current[1]][$current[2]]) && in_array((string) $key, $itemsSelected[$current[1]][$current[2]]) || ('add' == $item->getMode() && in_array((string) $key, $itemsDefaultValue))) {
                $element->setAttributes($element->attributes . ' selected');

                // REX_VAL
            } elseif (!isset($current[1]) && isset($itemsSelected) && is_array($itemsSelected) && in_array((string) $key, $itemsSelected) || ('add' == $item->getMode() && in_array((string) $key, $itemsDefaultValue))) {
                $element->setAttributes($element->attributes . ' selected');
            }
        } else {
            // set default value or selected
            $itemValueStr = is_array($itemValue) ? '' : (string) ($itemValue ?? '');
            if ($selected && ((string) $key == $itemValueStr || ('add' == $item->getMode() && (string) $key == $item->getDefaultValue()))) {
                $element->setAttributes($element->attributes . ' selected'); // add attribute selected
            }
        }

        if ($disabled) {
            $element->setAttributes($element->attributes . ' disabled');
        }

        // parse element
        return $this->parseElement($element, ('datalist-option' == $templateType) ? 'input' : 'select');
    }

    /**
     * Escaped die Beschriftung einer Option bzw. Optionsgruppe fuer die Ausgabe als Text
     * und als Attributwert. Vorhandene Entities (&nbsp; zum Einruecken, &amp; aus Modulen,
     * die schon selbst escapen) bleiben stehen und werden nicht doppelt kodiert; Markup
     * laesst sich damit nicht einschleusen.
     */
    private static function escapeOptionLabel(mixed $label): string
    {
        return htmlspecialchars(is_scalar($label) ? (string) $label : '', ENT_QUOTES, 'UTF-8', false);
    }

    /**
     * @description helper method to create checkboxes
     */
    private function generateCheckboxElement(MFormItem $item): void
    {
        // default manipulations
        $this->executeDefaultManipulations($item);

        $checkboxElements = '';

        // options must be given
        if (count($item->getOptions()) > 0) {
            foreach ($item->getOptions() as $key => $value) {
                $checkboxElements .= $this->createCheckElement($item, $key, $value); // create element by helper
                break;
            }
        }

        // create templateElement object
        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'))
            ->setElement($checkboxElements)
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        // add to output element array
        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    /**
     * @description helper method to create check elements [checkbox|radiobutton]
     */
    private function createCheckElement(MFormItem $item, int|string $key, mixed $value, ?int $count = null): string
    {
        // create element
        $element = new MFormElement();
        $element->setValue((string) $key)
            ->setId($item->getId())
            ->setVarId($this->varIdStr($item))
            ->setType($item->getType())
            ->setClass($item->getClass())
            ->setLabel((string) $value);

        $attributes = $item->getAttributes();

        // add count to id
        if (is_numeric($count)) {
            $element->setId($item->getId() . $count);
        }
        // add data toggle
        if (count($item->getToggleOptions()) > 0 && array_key_exists($key, $item->getToggleOptions())) {
            $toggle = $item->getToggleOptions();
            if (is_array($item->getToggleOptions()[$key]) && 2 == count($item->getToggleOptions()[$key])) {
                $attributes[':data-toggle-item'] = $item->getToggleOptions()[$key][1];
                $toggle = null;
            }
            if (is_string($item->getToggleOptions()[$key])) {
                $attributes['data-toggle-item'] = $item->getToggleOptions()[$key];
            }
        }
        if (isset($attributes['data-toggle-item']) || isset($attributes[':data-toggle-item'])) {
            if ('checkbox' == $item->getType()) {
                $attributes = array_merge(['data-checkbox-toggle' => 'collapse'], $attributes);
            }
            if ('radio' == $item->getType()) {
                $attributes = array_merge(['data-radio-toggle' => 'collapse'], $attributes);
            }
        }
        // set checked by value or default value
        if ($key == $item->getValue() || ('add' == $item->getMode() && $key == $item->getDefaultValue())) {
            $element->setAttributes(' checked="checked" ' . $this->parseAttributes($attributes));
        } else {
            $element->setAttributes($this->parseAttributes($attributes));
        }

        // parse element
        return $this->parseElement($element, 'input');
    }

    /**
     * @description Renders a styled multi-checkbox group.
     * Stores selected values as comma-separated string in a hidden input.
     */
    private function generateCheckboxGroupElement(MFormItem $item): void
    {
        $this->executeDefaultManipulations($item);

        // Collect varId as bracket notation for the hidden input name
        $varIdParts = $item->getVarId();
        $varIdStr = is_array($varIdParts)
            ? '[' . implode('][', $varIdParts) . ']'
            : (string) $varIdParts;

        $currentValue = is_array($item->getValue()) ? '' : (string) ($item->getValue() ?? '');
        $selectedValues = '' !== $currentValue
            ? array_flip(array_filter(explode(',', $currentValue)))
            : [];

        $uid = 'mform-cbg-' . preg_replace('/[^a-z0-9]/i', '-', $varIdStr);

        $attrs = $item->getAttributes();
        $layout = isset($attrs['layout']) && 'vertical' === $attrs['layout'] ? ' mform-cbg--vertical' : '';
        $modeAttr = isset($attrs['mode']) && 'radio' === $attrs['mode'] ? ' data-mode="radio"' : '';

        $html = '<div class="mform-checkbox-group' . $layout . '"' . $modeAttr . ' data-cbg-id="' . htmlspecialchars($uid, ENT_QUOTES) . '">';
        $html .= '<input type="hidden"'
            . ' id="' . htmlspecialchars($uid, ENT_QUOTES) . '"'
            . ' name="REX_INPUT_VALUE' . htmlspecialchars($varIdStr, ENT_QUOTES) . '"'
            . ' value="' . htmlspecialchars($currentValue, ENT_QUOTES) . '"'
            . ' class="mform-cbg-value">';

        foreach ($item->getOptions() as $key => $label) {
            $strKey = (string) $key;
            $isChecked = isset($selectedValues[$strKey]);
            $activeClass = $isChecked ? ' active' : '';
            $html .= '<label class="mform-cbg-option' . $activeClass . '" data-value="' . htmlspecialchars($strKey, ENT_QUOTES) . '">';
            $html .= '<span class="mform-cbg-indicator"></span>';
            $html .= htmlspecialchars((string) $label, ENT_QUOTES);
            $html .= '</label>';
        }
        $html .= '</div>';

        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'))
            ->setElement($html)
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    /**
     * Tags-Widget: Hidden-Input mit kommaseparierten Tags, Markup aus MFormTagsWidget.
     */
    private function generateTagsElement(MFormItem $item): void
    {
        $this->executeDefaultManipulations($item);

        $varIdParts = $item->getVarId();
        $varIdStr = is_array($varIdParts)
            ? '[' . implode('][', $varIdParts) . ']'
            : (string) $varIdParts;
        $currentValue = is_array($item->getValue()) ? '' : (string) ($item->getValue() ?? '');
        $uid = 'mform-tags-' . preg_replace('/[^a-z0-9]/i', '-', $varIdStr);

        $html = MFormTagsWidget::render(
            $uid,
            ' name="REX_INPUT_VALUE' . htmlspecialchars($varIdStr, ENT_QUOTES) . '"',
            $currentValue,
            MFormTagsWidget::suggestions($item->getOptions()),
            $item->getAttributes(),
        );

        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'))
            ->setElement($html)
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    /**
     * @description Renders a color swatch picker – text input with preview square and predefined color/class popup.
     */
    private function generateColorSwatchElement(MFormItem $item): void
    {
        $this->executeDefaultManipulations($item);

        $varIdParts = $item->getVarId();
        $varIdStr = is_array($varIdParts)
            ? '[' . implode('][', $varIdParts) . ']'
            : (string) $varIdParts;

        $uid = 'mform-cs-' . preg_replace('/[^a-z0-9]/i', '-', $varIdStr);
        $currentValue = is_array($item->getValue()) ? '' : (string) ($item->getValue() ?? '');

        $swatchHtml = '';
        foreach ($item->getOptions() as $value => $label) {
            $strVal = (string) $value;
            $labelStr = is_array($label) ? (string) ($label['label'] ?? $strVal) : (string) $label;
            $previewColor = is_array($label) ? (string) ($label['preview'] ?? '') : '';
            if (str_starts_with($strVal, '.')) {
                $styleAttr = '' !== $previewColor ? ' style="background-color:' . htmlspecialchars($previewColor, ENT_QUOTES) . '"' : '';
                $dataPreview = '' !== $previewColor ? ' data-preview-color="' . htmlspecialchars($previewColor, ENT_QUOTES) . '"' : '';
                $swatchHtml .= sprintf(
                    '<button type="button" class="mform-cs-swatch mform-cs-swatch--class" data-value="%s"%s%s title="%s"></button>',
                    htmlspecialchars($strVal, ENT_QUOTES),
                    $styleAttr,
                    $dataPreview,
                    htmlspecialchars($labelStr, ENT_QUOTES),
                );
            } else {
                $swatchHtml .= sprintf(
                    '<button type="button" class="mform-cs-swatch" data-value="%s" style="background-color:%s" title="%s"></button>',
                    htmlspecialchars($strVal, ENT_QUOTES),
                    htmlspecialchars($strVal, ENT_QUOTES),
                    htmlspecialchars($labelStr, ENT_QUOTES),
                );
            }
        }

        $html = sprintf(
            '<div class="mform-color-swatch" data-cs-id="%s">'
            . '<div class="input-group">'
            . '<span class="input-group-addon"><span class="mform-cs-preview"></span></span>'
            . '<input type="text" class="form-control mform-cs-input" id="%s"'
            . ' name="REX_INPUT_VALUE%s" value="%s">'
            . '<span class="input-group-btn">'
            . '<button type="button" class="btn btn-default mform-cs-btn" tabindex="-1">'
            . '<i class="rex-icon fa-tint"></i>'
            . '</button>'
            . '</span>'
            . '</div>'
            . '<div class="mform-cs-popup">%s</div>'
            . '</div>',
            htmlspecialchars($uid, ENT_QUOTES),
            htmlspecialchars($uid, ENT_QUOTES),
            htmlspecialchars($varIdStr, ENT_QUOTES),
            htmlspecialchars($currentValue, ENT_QUOTES),
            $swatchHtml,
        );

        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'))
            ->setElement($html)
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    /**
     * @description helper method to create radiobutton element
     */
    private function generateRadioElement(MFormItem $item): void
    {
        // default manipulations
        $this->executeDefaultManipulations($item);
        $radioElements = '';

        // options must be given
        if (count($item->getOptions()) > 0) {
            $count = 0; // init count
            foreach ($item->getOptions() as $key => $value) {
                ++$count; // + count
                $radioElements .= $this->createCheckElement($item, $key, $value, $count); // create element by helper
            }
        }

        // create templateElement object
        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'))
            ->setElement($radioElements)
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        // add to output element array
        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    /**
     * @description helper method to create media input elements [media|medialist]
     */
    private function generateMediaElement(MFormItem $item): void
    {
        $dom = HtmlFragment::parse('');
        $inputValue = false;

        // Mehrteilige IDs (1.0.feld) speichern in REX_INPUT_VALUE. Die Form der
        // Variablen-ID (Array oder bereits von setVarAndIds() geklammerter String
        // nach einem frueheren show()) darf das Ergebnis nicht aendern.
        if (count($this->varIdParts($item)) > 1) {
            $inputValue = true;
        }
        if (is_array($item->getVarId()) && count($item->getVarId()) > 0) {
            $this->executeDefaultManipulations($item, false, false);
        }

        // create templateElement object
        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'));
        $parameter = $item->getParameter();
        $attributes = $item->getAttributes();

        if (isset($parameter['types'])) {
            $parameter['types'] = str_replace(' ', '', strtolower($parameter['types']));
        }

        switch ($item->getType()) {
            default:
            case 'media':
                $id = $this->getWidgetId($item);
                if (MForm::isUsingCustomLinkForClassicWidgets()) {
                    // custom_link-Widget, speichert aber in REX_INPUT_MEDIA – Format bleibt kompatibel
                    $inputSlot = ($inputValue) ? 'REX_INPUT_VALUE' : 'REX_INPUT_MEDIA';
                    $mediaArgs = [
                        'media' => 1,
                        'intern' => 0,
                        'external' => 0,
                        'mailto' => 0,
                        'phone' => 0,
                        'anchor' => 0,
                        'class' => $item->class,
                    ];
                    if (isset($parameter['types'])) {
                        $mediaArgs['types'] = $parameter['types'];
                    }
                    if (isset($parameter['media_category'])) {
                        $mediaArgs['media_category'] = $parameter['media_category'];
                    } elseif (isset($parameter['category'])) {
                        $mediaArgs['media_category'] = $parameter['category'];
                    }
                    if (isset($parameter['preview'])) {
                        $mediaArgs['preview'] = $parameter['preview'];
                    }
                    $html = rex_var_custom_link::getWidget($id, $inputSlot . $this->varIdBracketed($item), $item->getValue(), $mediaArgs, false);
                    $dom = HtmlFragment::parse($html);
                    $inputs = $dom->getElementsByTagName('input');
                    $this->prepareLinkInput($dom, $inputs, $item, $attributes);
                } else {
                    $inputValue = ($inputValue) ? 'REX_INPUT_VALUE' : 'REX_INPUT_MEDIA';
                    $html = rex_var_media::getWidget((int) $id, $inputValue . $this->varIdBracketed($item), $item->getValue(), $parameter);
                    $dom = HtmlFragment::parse($html);
                    $inputs = $dom->getElementsByTagName('input');
                    $this->prepareLinkInput($dom, $inputs, $item, $attributes);
                    $this->processNodeFormElements($inputs, $item, 'REX_MEDIA_' . (int) $id);
                }
                break;
            case 'mform-media':
                $inputValue = ($inputValue) ? 'REX_INPUT_VALUE' : 'REX_INPUT_VALUE';
                $id = $this->getWidgetId($item);

                $mediaArgs = [
                    'media' => 1,
                    'intern' => 0,
                    'external' => 0,
                    'mailto' => 0,
                    'phone' => 0,
                    'anchor' => 0,
                    'class' => $item->class,
                ];
                if (isset($parameter['types'])) {
                    $mediaArgs['types'] = $parameter['types'];
                }
                if (isset($parameter['media_category'])) {
                    $mediaArgs['media_category'] = $parameter['media_category'];
                }
                if (isset($parameter['category']) && !isset($mediaArgs['media_category'])) {
                    $mediaArgs['media_category'] = $parameter['category'];
                }
                if (isset($parameter['preview'])) {
                    $mediaArgs['preview'] = $parameter['preview'];
                }

                $html = rex_var_custom_link::getWidget($id, $inputValue . $this->varIdBracketed($item), $item->getValue(), $mediaArgs, false);

                $dom = HtmlFragment::parse($html);
                $inputs = $dom->getElementsByTagName('input');
                $this->prepareLinkInput($dom, $inputs, $item, $attributes);
                break;
            case 'imglist':
            case 'medialist':
                $inputValue = ($inputValue) ? 'REX_INPUT_VALUE' : 'REX_INPUT_MEDIALIST';
                $id = $this->getWidgetId($item);
                $value = (!is_string($item->getValue())) ? '' : $item->getValue();
                if ('medialist' === $item->getType()) {
                    if (MForm::isUsingCustomLinkForClassicWidgets()) {
                        $html = rex_var_custom_medialist::getWidget($id, $inputValue . $this->varIdBracketed($item), $value, $parameter);
                    } else {
                        $html = rex_var_medialist::getWidget($id, $inputValue . $this->varIdBracketed($item), $value, $parameter);
                    }
                } else {
                    $class = 'rex_var_' . $item->getType();
                    // @phpstan-ignore-next-line
                    $html = $class::getWidget($id, $inputValue . $this->varIdBracketed($item), $value, $parameter);
                }

                $dom = HtmlFragment::parse($html);
                $selects = $dom->getElementsByTagName('select');
                $inputs = $dom->getElementsByTagName('input');

                $this->processNodeFormElements($selects, $item, 'REX_MEDIALIST_SELECT_' . $id);
                $this->processNodeFormElements($inputs, $item, 'REX_MEDIALIST_' . $id);

                $this->prepareLinkInput($dom, $inputs, $item, $attributes);
                break;
        }

        $body = $this->getBodyInner($dom);
        $body = $this->addClickPrevent($body, $attributes);

        // get body inner
        $templateElement->setElement($body)
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        // add to output element array
        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    /**
     * @description link, linklist
     */
    private function generateLinkElement(MFormItem $item): void
    {
        $dom = HtmlFragment::parse('');
        $inputValue = false;

        // Mehrteilige IDs (1.0.feld) speichern in REX_INPUT_VALUE. Die Form der
        // Variablen-ID (Array oder bereits von setVarAndIds() geklammerter String
        // nach einem frueheren show()) darf das Ergebnis nicht aendern.
        if (count($this->varIdParts($item)) > 1) {
            $inputValue = true;
        }
        if (is_array($item->getVarId()) && count($item->getVarId()) > 0) {
            $this->executeDefaultManipulations($item, false, false);
        }

        // create templateElement object
        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'));
        $parameter = $item->getParameter();
        $attributes = $item->getAttributes();

        if (isset($parameter['types'])) {
            $parameter['types'] = str_replace(' ', '', strtolower($parameter['types']));
        }

        switch ($item->getType()) {
            default:
            case 'link':
                $id = $this->getWidgetId($item);
                if (MForm::isUsingCustomLinkForClassicWidgets()) {
                    // custom_link-Widget, speichert aber in REX_INPUT_LINK – Format bleibt kompatibel
                    $inputSlot = ($inputValue) ? 'REX_INPUT_VALUE' : 'REX_INPUT_LINK';
                    $linkArgs = [
                        'intern' => 1,
                        'external' => 0,
                        'media' => 0,
                        'mailto' => 0,
                        'phone' => 0,
                        'anchor' => 0,
                        'class' => $item->class,
                    ];
                    if (isset($parameter['category'])) {
                        $linkArgs['category'] = $parameter['category'];
                    }
                    $html = rex_var_custom_link::getWidget($id, $inputSlot . $this->varIdBracketed($item), $item->getValue(), $linkArgs, false);
                    $dom = HtmlFragment::parse($html);
                    $inputs = $dom->getElementsByTagName('input');
                    $this->prepareLinkInput($dom, $inputs, $item, $attributes);
                } else {
                    $inputValue = ($inputValue) ? 'REX_INPUT_VALUE' : 'REX_INPUT_LINK';
                    $html = rex_var_link::getWidget($id, $inputValue . $this->varIdBracketed($item), $item->getValue(), $parameter);
                    $dom = HtmlFragment::parse($html);
                    $inputs = $dom->getElementsByTagName('input');
                    foreach ($inputs as $input) {
                        $this->processNodeFormElement($input, $item, 'REX_LINK_' . (int) $id);
                        if ('text' == $input->getAttribute('type')) {
                            $input->setAttribute('id', $input->getAttribute('id') . '_NAME');
                        }
                    }
                    $this->prepareLinkInput($dom, $inputs, $item, $attributes);
                }
                break;
            case 'mform-link':
                $inputValue = ($inputValue) ? 'REX_INPUT_VALUE' : 'REX_INPUT_VALUE';
                $id = $this->getWidgetId($item);

                $linkArgs = [
                    'intern' => 1,
                    'external' => 0,
                    'media' => 0,
                    'mailto' => 0,
                    'phone' => 0,
                    'anchor' => 0,
                    'class' => $item->class,
                ];
                if (isset($parameter['category'])) {
                    $linkArgs['category'] = $parameter['category'];
                }

                $html = rex_var_custom_link::getWidget($id, $inputValue . $this->varIdBracketed($item), $item->getValue(), $linkArgs, false);

                $dom = HtmlFragment::parse($html);
                $inputs = $dom->getElementsByTagName('input');
                $this->prepareLinkInput($dom, $inputs, $item, $attributes);
                break;
            case 'linklist':
                $inputValue = ($inputValue) ? 'REX_INPUT_VALUE' : 'REX_INPUT_LINKLIST';
                $id = $this->getWidgetId($item);
                if (MForm::isUsingCustomLinkForClassicWidgets()) {
                    $html = rex_var_custom_linklist::getWidget($id, $inputValue . $this->varIdBracketed($item), is_array($item->getValue()) ? '' : (string) ($item->getValue() ?? ''), $parameter);
                } else {
                    $html = rex_var_linklist::getWidget($id, $inputValue . $this->varIdBracketed($item), is_array($item->getValue()) ? '' : (string) ($item->getValue() ?? ''), $parameter);
                }

                $dom = HtmlFragment::parse($html);
                $selects = $dom->getElementsByTagName('select');
                $inputs = $dom->getElementsByTagName('input');

                $this->processNodeFormElements($selects, $item, 'REX_LINKLIST_SELECT_' . $id);
                $this->processNodeFormElements($inputs, $item, 'REX_LINKLIST_' . $id);

                $this->prepareLinkInput($dom, $inputs, $item, $attributes);
                break;
        }

        $body = $this->getBodyInner($dom);
        $body = $this->addClickPrevent($body, $attributes);

        // get body inner
        $templateElement->setElement($body)
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        // add to output element array
        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    /**
     * @param array<string, mixed> $attributes
     * @param HTMLCollection<Element> $inputs
     */
    private function prepareLinkInput(HTMLDocument $dom, HTMLCollection $inputs, MFormItem $item, array $attributes): void
    {
        foreach ($inputs as $input) {
            switch ($input->getAttribute('type')) {
                case 'text':
                    if (isset($attributes['repeater_link']) && true === $attributes['repeater_link']) {
                        $this->processNodeFormElement($input, $item);
                        $input->setAttribute(':id', "'" . $attributes['item_name_key'] . "-'+" . $attributes['repeaterId'] . 'Index' . ((isset($attributes['parent_id'])) ? "+'-'+" . $attributes['parent_id'] . 'Index' : '') . "+'_NAME'");
                    } else {
                        $this->processNodeFormElement($input, $item);
                    }
                    break;
                case 'hidden':
                    if (isset($attributes['repeater_link']) && true === $attributes['repeater_link']) {
                        $this->processNodeFormElement($input, $item);
                        $input->setAttribute(':id', "'" . $attributes['item_name_key'] . "-'+" . $attributes['repeaterId'] . 'Index' . ((isset($attributes['parent_id'])) ? "+'-'+" . $attributes['parent_id'] . 'Index' : ''));
                    } else {
                        $this->processNodeFormElement($input, $item);
                    }
                    break;
            }
        }

        if (isset($attributes['repeater_link']) && true === $attributes['repeater_link']) {
            $links = $dom->getElementsByTagName('a');
            foreach ($links as $link) {
                $onclick = $link->getAttribute('onclick');
                $groups = explode('.', $attributes['groups']);
                $linkAttributes = '';
                if (str_contains($onclick, 'openLinkMap')) {
                    $linkAttributes = "addLink('" . $attributes['item_name_key'] . "-'+" . $attributes['repeaterId'] . 'Index, ' . $attributes['repeaterId'] . "Index, '" . $attributes['item_name_key'] . "')";
                    if (null !== $attributes['parent_id']) {
                        $linkAttributes = "addLink('" . $attributes['item_name_key'] . "-'+" . $attributes['repeaterId'] . "Index+'-'+" . $attributes['parent_id'] . 'Index, ' . $attributes['parent_id'] . "Index, '" . $attributes['item_name_key'] . "', '" . ($groups[1] ?? '') . "', " . $attributes['repeaterId'] . 'Index)';
                    }
                }
                if (str_contains($onclick, 'deleteREXLink')) {
                    $linkAttributes = 'removeLink(' . $attributes['repeaterId'] . "Index, '" . $attributes['item_name_key'] . "')";
                    if (null !== $attributes['parent_id']) {
                        $linkAttributes = 'removeLink(' . $attributes['parent_id'] . "Index, '" . $attributes['item_name_key'] . "', '" . ($groups[1] ?? '') . "', " . $attributes['repeaterId'] . 'Index)';
                    }
                }
                if (str_contains($onclick, 'Media')) {
                    $method = 'openMedia';
                    if (str_contains($onclick, 'addREXMedia(')) {
                        $method = 'addMedia';
                    }
                    if (str_contains($onclick, 'deleteREXMedia(')) {
                        $method = 'deleteMedia';
                    }
                    if (str_contains($onclick, 'viewREXMedia(')) {
                        $method = 'viewMedia';
                    }
                    if (str_contains($onclick, 'openREXMedialist(')) {
                        $method = 'openMedialist';
                    }
                    if (str_contains($onclick, 'addREXMedialist(')) {
                        $method = 'addMedialist';
                    }
                    if (str_contains($onclick, 'deleteREXMedialist(')) {
                        $method = 'deleteMedialist';
                    }
                    if (str_contains($onclick, 'viewREXMedialist(')) {
                        $method = 'viewMedialist';
                    }
                    $linkAttributes = "$method('" . $attributes['item_name_key'] . '-' . $attributes['repeaterId'] . "-'+" . $attributes['repeaterId'] . 'Index, ' . $attributes['repeaterId'] . "Index, '" . $attributes['item_name_key'] . "')";
                    if (null !== $attributes['parent_id'] && $attributes['parent_id'] != $attributes['repeaterId']) {
                        $linkAttributes = "$method('" . $attributes['item_name_key'] . '-' . $attributes['repeaterId'] . "-'+" . $attributes['repeaterId'] . "Index+'-" . $attributes['parent_id'] . "-'+" . $attributes['parent_id'] . 'Index, ' . $attributes['parent_id'] . "Index, '" . $attributes['item_name_key'] . "', '" . ($groups[1] ?? '') . "', " . $attributes['repeaterId'] . 'Index)';
                    }
                }
                $link->setAttribute('click.prevent', $linkAttributes);
                $link->removeAttribute('onclick');
            }
        }
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function addClickPrevent(string $body, array $attributes): string
    {
        if (isset($attributes['repeater_link']) && true === $attributes['repeater_link']) {
            $body = str_replace('click.prevent', '@click.prevent', $body);
        }
        return $body;
    }

    /** @param HTMLCollection<Element> $elements */
    private function processNodeFormElements(HTMLCollection $elements, MFormItem $item, string|int|null $id = null): void
    {
        foreach ($elements as $element) {
            $this->processNodeFormElement($element, $item, $id);
        }
    }

    private function processNodeFormElement(Element $element, MFormItem $item, string|int|null $id = null): void
    {
        if (count($item->getAttributes()) > 0) {
            foreach ($item->getAttributes() as $key => $value) {
                // Steuerwerte fuer die form-group gehoeren nicht ans Eingabeelement.
                if (in_array($key, ['form-group-class', 'form-group-attributes', 'a11y'], true)) {
                    continue;
                }
                if (is_array($value)) {
                    foreach ($value as $vKey => $vValue) {
                        if (!is_array($vValue)) {
                            $element->setAttribute($vKey, (string) $vValue);
                        }
                    }
                } else {
                    $element->setAttribute((string) $key, (string) $value);
                }
            }
        }
        if (null !== $id) {
            $element->setAttribute('id', (string) $id);
        }
    }

    /**
     * Widget-ID (crc32 der Variablen-ID) fuer REX_MEDIA_/REX_LINK_-Widgets.
     * Liest die Variablen-ID nur -- keine Mutation des Items: show() kann
     * mehrfach laufen (Aufrufer duerfen show() wiederholen), und ein zurueckgeschriebener
     * String liess is_array(getVarId()) beim naechsten Durchlauf fehlschlagen
     * (REX_INPUT_MEDIA statt REX_INPUT_VALUE bei mehrteiligen IDs) bzw. wurde
     * erneut beschnitten (leerer Feldname, identische Widget-IDs).
     */
    private function getWidgetId(MFormItem $item): string
    {
        $varId = $this->varIdParts($item);

        foreach ($varId as $key => $val) {
            if (!is_numeric($val)) {
                $varId[$key] = abs(crc32($val));
            }
        }

        return (string) abs(crc32(implode('', $varId)));
    }

    /**
     * Segmente der Variablen-ID ("1.0.feld" -> ['1', '0', 'feld']), unabhaengig
     * von der Form (Array oder geklammerter String).
     *
     * @return list<string>
     */
    private function varIdParts(MFormItem $item): array
    {
        $inner = trim($this->varIdBracketed($item), '[]');
        return '' === $inner ? [] : explode('][', $inner);
    }

    /**
     * Variablen-ID in Klammerform fuer Feldnamen: "[1]" bzw. "[1][0][feld]",
     * unabhaengig davon, ob das Item ein Array oder einen String traegt.
     */
    private function varIdBracketed(MFormItem $item): string
    {
        $v = $item->getVarId();
        if (is_array($v)) {
            return '[' . implode('][', $v) . ']';
        }
        $v = (string) $v;
        if (str_starts_with($v, '[') && str_ends_with($v, ']')) {
            return $v;
        }
        return '[' . $v . ']';
    }

    private function generateCustomLinkElement(MFormItem $item): void
    {
        // default manipulations
        $this->executeDefaultManipulations($item, false, false);

        foreach (['intern' => 'enable', 'extern' => 'enable', 'media' => 'enable', 'mailto' => 'enable', 'tel' => 'disable', 'anchor' => 'enable'] as $key => $value) {
            $value = (($item->getAttributes()['data-' . $key] ?? $value) == 'enable');
            $key = ('extern' == $key) ? 'external' : $key;
            $key = ('tel' == $key) ? 'phone' : $key;
            $item->setParameter(array_merge($item->getParameter(), [$key => $value]));
        }
        foreach (['data-media-type' => 'types', 'data-types' => 'types', 'types' => 'types', 'data-extern-link-prefix' => 'external_prefix', 'data-link-category' => 'category', 'data-media-category' => 'media_category'] as $data => $key) {
            if (isset($item->getAttributes()[$data])) {
                $item->setParameter(array_merge($item->getParameter(), [$key => $item->getAttributes()[$data]]));
            }
        }

        $item->setId(str_replace(['_', ']', '['], '', random_int(100, 999) . $this->varIdStr($item)));

        // create templateElement object
        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'));

        $parameter = $item->getParameter();
        $attributes = $item->getAttributes();

        if (!isset($parameter['ylink']) && isset($item->getAttributes()['ylink'])) {
            $parameter['ylink'] = $item->getAttributes()['ylink'];
        }
        $parameter['class'] = $item->class;

        $div = null;
        $html = '';

        try {
            $html = rex_var_custom_link::getWidget($item->getId(), 'REX_INPUT_VALUE' . $this->varIdStr($item), $item->getValue(), $parameter, false);
            $dom = HtmlFragment::parse($html);
            $div = $dom->getElementsByTagName('div');
            $inputs = $dom->getElementsByTagName('input');
            $this->prepareLinkInput($dom, $inputs, $item, $attributes);
        } catch (Exception $e) {
            rex_logger::logException($e);
        }

        if (null !== $div) {
            foreach ($div as $divItem) {
                if ($divItem->hasChildNodes()) {
                    $divItem->setAttribute('data-id', $item->getId());
                    $divItem->setAttribute('data-clang', (string) rex_clang::getCurrentId());
                    $divItem->setAttribute('class', $divItem->getAttribute('class') . ' custom-link');
                    foreach ($divItem->childNodes as $childNode) {
                        if (!($childNode instanceof Element)) {
                            continue;
                        }
                        if (($childNode->hasAttribute('class')
                                && 'form-control' == $childNode->getAttribute('class'))
                            && ($childNode->hasAttribute('value')
                                && '' == $childNode->getAttribute('value'))) {
                            $childNode->setAttribute('value', is_array($item->getValue()) ? '' : (string) ($item->getValue() ?? ''));
                            if (count($item->getAttributes()) > 0) {
                                foreach ($item->getAttributes() as $key => $value) {
                                    $childNode->setAttribute((string) $key, (string) $value);
                                }
                            }
                        }
                    }
                    $html = $this->getBodyInner($divItem);
                    break;
                }
            }
        }
        $templateElement->setElement($html)
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        $templateElement = rex_extension::registerPoint(
            new rex_extension_point('mform/mformParser.generateCustomLinkElement', $templateElement, [
                'item' => $item,
            ]),
        );

        // add to output element array
        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    private function executeDefaultManipulations(MFormItem $item, bool $setCustomId = true, bool $setDefaultClass = true): void
    {
        MFormItemManipulator::setVarAndIds($item); // transform ids for template usage
        if ($setCustomId) {
            MFormItemManipulator::setCustomId($item);
        } // set optional custom id
        if ($setDefaultClass) {
            MFormItemManipulator::setDefaultClass($item);
        } // set default class for r5 mform default theme
    }

    /**
     * Returns the varId as a bracket-notation string.
     * Array [1, 2] becomes '[1][2]'; string is returned as-is.
     */
    private function varIdStr(MFormItem $item): string
    {
        $v = $item->getVarId();
        return is_array($v) ? '[' . implode('][', $v) . ']' : (string) $v;
    }

    private function getBodyInner(HTMLDocument|Element $node): string
    {
        return HtmlFragment::inner($node);
    }

    private function generateCustomLinkMultiElement(MFormItem $item): void
    {
        $this->executeDefaultManipulations($item, false, false);

        // Forward custom-link type-toggle args to inner widget
        foreach (['intern' => 'enable', 'extern' => 'enable', 'media' => 'enable', 'mailto' => 'enable', 'tel' => 'disable', 'anchor' => 'enable'] as $key => $value) {
            $value = (($item->getAttributes()['data-' . $key] ?? $value) == 'enable');
            $key = ('extern' == $key) ? 'external' : $key;
            $key = ('tel' == $key) ? 'phone' : $key;
            $item->setParameter(array_merge($item->getParameter(), [$key => $value]));
        }
        foreach (['data-media-type' => 'types', 'data-types' => 'types', 'types' => 'types', 'data-extern-link-prefix' => 'external_prefix', 'data-link-category' => 'category', 'data-media-category' => 'media_category'] as $data => $key) {
            if (isset($item->getAttributes()[$data])) {
                $item->setParameter(array_merge($item->getParameter(), [$key => $item->getAttributes()[$data]]));
            }
        }

        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'));

        $parameter = $item->getParameter();
        if (isset($item->getAttributes()['btn_add'])) {
            $parameter['btn_add'] = $item->getAttributes()['btn_add'];
        }

        // MFormValueHandler decodes stored JSON arrays automatically.
        // If getValue() is an array (decoded), fall back to the raw JSON string from getStringValue().
        $rawItemValue = $item->getValue();
        $value = is_string($rawItemValue) ? $rawItemValue : $item->getStringValue();
        $html = rex_var_custom_link_multi::getWidget(
            $this->varIdStr($item),
            'REX_INPUT_VALUE' . $this->varIdStr($item),
            $value,
            $parameter,
        );

        $templateElement->setElement($html)
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    /**
     * @param array<int|string, MFormItem|MForm> $items
     */
    private function parseFormFields(array $items): void
    {
        try {
            if (count($items) > 0) {
                $skipKeys = [];
                foreach ($items as $key => $item) {
                    if (in_array($key, $skipKeys, true)) {
                        continue;
                    }

                    if ($item instanceof MForm) {
                        $mformItem = new MFormItem();
                        $mformItem->setType('html')
                            ->setValue($item->show());
                        $item = $mformItem;
                    }

                    $itemType = $item->getType();

                    // Opt-in A11y-Prüfung: a11y-Option in form-group-Attribute umsetzen (#397).
                    MediaMetaChecker::applyToItem($item);

                    if (MFormFieldTypeCore::isSimpleInputType($itemType)) {
                        $this->generateInputElement($item);
                        continue;
                    }

                    if (MFormFieldTypeCore::isTextareaLikeType($itemType)) {
                        $this->generateAreaElement($item);
                        continue;
                    }

                    if (FieldTypeRegistry::has($itemType)) {
                        $this->generateRegisteredElement($item);
                        continue;
                    }

                    switch ($itemType) {
                        // OPEN REPEATER
                        case 'repeater':
                            $this->openRepeaterElement($item, $key, $items, $skipKeys);
                            break;
                            // CLOSE REPEATER
                        case 'close-repeater':
                            $this->closeRepeaterElement($item);
                            break;

                            // OPEN WRAPPER ELEMENT
                        case 'tab':
                        case 'fieldset':
                        case 'collapse':
                        case 'inline':
                        case 'column':
                        case 'modal':
                        case 'start-group-tab':
                        case 'start-group-collapse':
                        case 'start-group-inline':
                        case 'start-group-column':
                            $this->openWrapperElement($item, $key, $items);
                            break;
                            // CLOSE WRAPPER ELEMENT
                        case 'close-tab':
                        case 'close-fieldset':
                        case 'close-collapse':
                        case 'close-inline':
                        case 'close-column':
                        case 'close-modal':
                        case 'close-group-tab':
                        case 'close-group-collapse':
                        case 'close-group-inline':
                        case 'close-group-column':
                            $this->closeWrapperElement($item->getType());
                            break;

                            // FORM ELEMENTS
                        case 'html':
                        case 'headline':
                        case 'description':
                        case 'alert':
                            $this->generateLineElement($item);
                            break;
                        case 'hidden':
                            $this->generateHiddenInputElement($item);
                            break;
                        case 'select':
                        case 'multiselect':
                            $this->generateOptionsElement($item);
                            break;
                        case 'radio':
                            $this->generateRadioElement($item);
                            break;
                        case 'checkbox':
                        case 'multicheckbox':
                            $this->generateCheckboxElement($item);
                            break;
                        case 'checkbox-group':
                            $this->generateCheckboxGroupElement($item);
                            break;
                        case 'tags':
                            $this->generateTagsElement($item);
                            break;
                        case 'color-swatch':
                            $this->generateColorSwatchElement($item);
                            break;
                        case 'link':
                        case 'mform-link':
                        case 'linklist':
                            $this->generateLinkElement($item);
                            break;
                        case 'custom-link':
                            $this->generateCustomLinkElement($item);
                            break;
                        case 'custom-link-multi':
                            $this->generateCustomLinkMultiElement($item);
                            break;
                        case 'media':
                        case 'mform-media':
                        case 'medialist':
                        case 'imglist':
                            $this->generateMediaElement($item);
                            break;
                    }
                }
            }
        } catch (Exception $e) {
            rex_logger::logException($e);
        }
    }

    /**
     * Registrierter Feldtyp (FieldTypeRegistry): Label, Notice und form-group
     * kommen von MForm, das Formularelement vom Renderer des Typs.
     */
    private function generateRegisteredElement(MFormItem $item): void
    {
        $renderer = FieldTypeRegistry::get($item->getType());
        if (null === $renderer) {
            return;
        }
        $this->executeDefaultManipulations($item);

        $attributes = $item->getAttributes();
        unset($attributes['label'], $attributes['notice'], $attributes['id'], $attributes['class'], $attributes['full'], $attributes['default-value']);
        $attributeHtml = '';
        foreach ($attributes as $key => $value) {
            if (is_scalar($value)) {
                $attributeHtml .= ' ' . htmlspecialchars((string) $key, ENT_QUOTES) . '="' . htmlspecialchars((string) $value, ENT_QUOTES) . '"';
            }
        }
        $context = new FieldRenderContext(
            FieldRenderContext::MODE_FORM,
            'REX_INPUT_VALUE' . $this->varIdBracketed($item),
            $item->getId(),
            '',
            is_array($item->getValue()) ? '' : (string) ($item->getValue() ?? ''),
            $item->getClass(),
            $attributeHtml,
        );

        $templateElement = new MFormElement();
        $templateElement->setLabel($this->parseElement($this->createLabelElement($item), 'base'))
            ->setElement($renderer->render($item, $context))
            ->setNotice($item->getNotice())
            ->setType($this->getDefaultTemplateType($item, $templateElement));

        $this->applyFormGroupDecoration($item, $templateElement);

        $this->elements[] = $this->parseElement($templateElement, 'default');
    }

    private function createLabelElement(MFormItem $item): MFormElement
    {
        $label = new MFormElement();
        $label->setId($item->getId());

        if (array_key_exists(':id', $item->getAttributes())) {
            $label->setId($item->getId() . '" :for="' . $item->getAttributes()[':id']);
        }

        $label->setValue(MFormLabelRenderer::renderLabelHtml($item))
            ->setType('label');

        return $label;
    }

    /**
     * @param array<int|string, MFormItem|MForm> $items
     */
    public function parse(array $items, ?string $theme = null, bool $showWrapper = true, bool $debug = false): string
    {
        $this->debug = $debug;
        if (null !== $theme && $theme != $this->theme) {
            $this->theme = $theme;
        }

        $items = MFormGroupExtensionHelper::addColumnGroupExtensionItems($items);
        $items = MFormGroupExtensionHelper::addTabGroupExtensionItems($items);
        $items = MFormGroupExtensionHelper::addCollapseGroupExtensionItems($items);
        $items = MFormGroupExtensionHelper::addAccordionGroupExtensionItems($items);

        // show for debug items
        if ($this->debug) {
            dump(['items' => $items, 'theme' => $this->theme]);
        }

        $this->parseFormFields($items);

        if ($showWrapper) {
            // wrap elements
            $element = new MFormElement();
            $element->setOutput(implode('', $this->elements))
                ->setType('wrapper');
            // return output
            $output = $this->parseElement($element, 'wrapper');
        } else {
            $output = implode('', $this->elements);
        }
        return $output;
    }

    private function getDefaultTemplateType(MFormItem $item, MFormElement $templateElement): string
    {
        $templateType = 'default';

        // set default template
        if ('' !== $item->getLabelColClass() && '' !== $item->getFormItemColClass()) {
            $templateType .= '_custom'; // add _custom to template type
            $templateElement->setLabelColClass($item->getLabelColClass())
                ->setFormItemColClass($item->getFormItemColClass());
        }

        // is full flag true and template type default
        if ($item->isFull()) {
            $templateType .= '_full'; // add _full to template type
        }

        return $templateType;
    }

    private function parseElement(MFormElement $element, string $fragmentType): string
    {
        $element->setValue($element->value);

        $keys = $element->getKeys();
        $vals = $element->getValues();

        // Wrapper laufen ueber den gemeinsamen Renderer (gleiches Fragment wie der Flex-Repeater).
        if ('wrapper' === $fragmentType) {
            /** @var array<string, mixed> $vars */
            $vars = array_combine($keys, $vals);

            return MFormWrapperRenderer::fragment((string) ($vars['type'] ?? ''), $vars, $this->theme);
        }

        $fragment = new rex_fragment();
        foreach ($keys as $index => $key) {
            $fragment->setVar($key, $vals[$index], false);
        }

        try {
            return $fragment->parse($this->theme . '/mform_' . $fragmentType . '.php');
        } catch (Exception $e) {
            rex_logger::logException($e);
            return rex_view::error($e->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function parseAttributes(array $attributes): string
    {
        $inlineAttributes = '';
        if (count($attributes) > 0) {
            foreach ($attributes as $key => $value) {
                if (is_array($value) || in_array($key, ['id', 'name', 'type', 'value', 'checked', 'selected', 'form-group-class', 'form-group-attributes', 'visible_if', 'hidden_if'], true)) {
                    continue;
                }
                // Werte escapen: JSON in data-mform-condition enthaelt Anfuehrungszeichen
                $inlineAttributes .= ' ' . $key . '="' . htmlspecialchars((string) $value, ENT_QUOTES) . '"';
            }
        }
        return $inlineAttributes;
    }

    private function applyFormGroupDecoration(MFormItem $item, MFormElement $templateElement): void
    {
        $formGroupClass = MFormFormGroupHelper::getExtraClass($item);
        if ('' !== $formGroupClass) {
            $templateElement->setClass(MFormLayoutCore::appendClass((string) $templateElement->class, $formGroupClass));
        }

        $formGroupAttributes = MFormFormGroupHelper::getAttributes($item);
        if ([] !== $formGroupAttributes) {
            // Werte HTML-escaped (JSON in data-Attributen), gleiche Serialisierung wie im Flex-Repeater.
            $templateElement->setFormGroupAttributes(MFormWrapperRenderer::attributes($formGroupAttributes, []));
        }
    }

}
