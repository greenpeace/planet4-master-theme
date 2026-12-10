import metadata from './block.json';
import {TimelineEditor} from './edit';
import {TimelineBlockV1} from './deprecated/TimelineBlockV1';
import {save} from './save';
import './style.scss';

const {registerBlockType} = wp.blocks;
const {useBlockProps} = wp.blockEditor;

registerBlockType(metadata, {
  edit: props => (
    <div {...useBlockProps()}>
      <TimelineEditor {...props} />
    </div>
  ),
  save,
  deprecated: [TimelineBlockV1],
});
