<?php

namespace Rockbuzz\LaraActivities\Relations\Concerns;

/**
 * Dispara pivotAttached, pivotDetached e pivotUpdated no model pai depois que a
 * tabela pivot é alterada. O payload é [$model, $relationName, $ids, $attributesById].
 *
 * Operações que não envolvem nenhum id (ex.: detach() numa relação vazia) não disparam evento.
 */
trait FiresPivotEvents
{
    public function attach($ids, array $attributes = [], $touch = true)
    {
        $records = $this->pivotEventRecords($ids, $attributes);

        $result = parent::attach($ids, $attributes, $touch);

        $this->firePivotEvent('pivotAttached', $records);

        return $result;
    }

    public function detach($ids = null, $touch = true)
    {
        // Sem ids, o Laravel apaga todas as linhas da pivot que casam com a relação
        // (incluindo wherePivot e o tipo, em relações morph): lemos essas mesmas linhas antes.
        $detachedIds = is_null($ids)
            ? $this->newPivotQuery()->pluck($this->relatedPivotKey)->all()
            : $this->parseIds($ids);

        $result = parent::detach($ids, $touch);

        $this->firePivotEvent('pivotDetached', array_fill_keys($detachedIds, []));

        return $result;
    }

    public function updateExistingPivot($id, array $attributes, $touch = true)
    {
        $result = parent::updateExistingPivot($id, $attributes, $touch);

        $this->firePivotEvent('pivotUpdated', array_fill_keys($this->parseIds($id), $attributes));

        return $result;
    }

    /**
     * Mesma normalização que o Laravel usa no attach(): aceita id, model, collection,
     * lista de ids ou [id => atributos].
     */
    protected function pivotEventRecords($ids, array $attributes): array
    {
        $records = [];

        foreach ($this->parseIds($ids) as $key => $value) {
            if (is_array($value)) {
                $records[$key] = array_merge($value, $attributes);
            } else {
                $records[$value] = $attributes;
            }
        }

        return $records;
    }

    protected function firePivotEvent(string $event, array $records): void
    {
        $dispatcher = $this->parent::getEventDispatcher();

        if ($records === [] || ! $dispatcher) {
            return;
        }

        $dispatcher->dispatch(
            "eloquent.{$event}: " . get_class($this->parent),
            [$this->parent, $this->getRelationName(), array_keys($records), $records]
        );
    }
}
