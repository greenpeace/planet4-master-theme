/**
 * Renders a skeleton with a pulse animation.
 *
 * @param {Object} props           Component props.
 * @param {string} props.className The className to be added to the skeleton block.
 *
 *
 * @return {JSX.Element} The rendered skeleton block.
 */
const SkeletonBlock = ({className = ''}) => <div className={`skeleton ${className}`} aria-hidden="true" />;

/**
 * Renders a list of placeholders while the actual posts are loading.
 *
 * @param {Object} props       Component props.
 * @param {number} props.items The amount of posts to be expected.
 *
 *
 * @return {Array} The placeholder list.
 */
const PostsPlaceholder = ({items}) => {
  const placeholders = [];
  for (let i = 0; i < items; i++) {
    placeholders.push(
      <li key={`placeholder-${i}`} className="wp-block-post query-list-item">
        <SkeletonBlock className="image query-list-item-image" />
        <div className="query-list-item-body">
          <SkeletonBlock className="terms wrapper-post-term" />
          <SkeletonBlock className="title" />
          <SkeletonBlock className="description" />
          <div className="query-list-item-meta d-flex flex-wrap">
            <SkeletonBlock className="author" />
            <SkeletonBlock className="date" />
          </div>
        </div>
      </li>
    );
  }

  return placeholders;
};

export default PostsPlaceholder;
