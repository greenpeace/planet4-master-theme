import metadata from '../block.json';
import {renderToString} from 'react-dom/server';

const {RawHTML} = wp.element;

const {sort_order, ...oldAttributes} = metadata.attributes; // eslint-disable-line no-unused-vars

export const TimelineBlockV1 = {
  apiVersion: metadata.apiVersion,
  supports: metadata.supports,
  attributes: oldAttributes,

  save: ({attributes}) => (
    <RawHTML>
      {renderToString(
        <div
          data-hydrate={metadata.name}
          data-attributes={JSON.stringify(attributes)}
        />
      )}
    </RawHTML>
  ),

  migrate: attributes => ({...attributes, sort_order: 'asc'}),
};
